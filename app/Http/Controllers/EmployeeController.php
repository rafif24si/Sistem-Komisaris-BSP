<?php

namespace App\Http\Controllers;

use App\Http\Requests\EmployeeRequest;
use App\Models\Department;
use App\Models\Employee;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class EmployeeController extends Controller
{
    /**
     * Display a listing of employees.
     */
    public function index(Request $request): Response
    {
        if (Auth::user()?->role !== 'super_admin') {
            abort(403, 'Akses Ditolak: Hanya Super Admin yang berhak mengelola data master pegawai.');
        }

        $search = $request->input('search');
        $departmentId = $request->input('department_id');

        $query = Employee::with('department')
            ->whereDoesntHave('user', fn ($q) => $q->withTrashed()->where('role', 'super_admin'));

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($departmentId) {
            $query->where('department_id', $departmentId);
        }

        $employees = $query->orderBy('name')->paginate(10)->withQueryString();
        $departments = Department::orderBy('name')->get(['id', 'code', 'name']);

        return Inertia::render('MasterData/Employees/Index', [
            'employees' => $employees,
            'departments' => $departments,
            'filters' => [
                'search' => $search,
                'department_id' => $departmentId,
            ],
        ]);
    }

    /**
     * Store a newly created employee.
     */
    public function store(EmployeeRequest $request): RedirectResponse
    {
        if (Auth::user()?->role !== 'super_admin') {
            abort(403, 'Akses Ditolak.');
        }

        $data = $request->validated();
        $trashed = Employee::onlyTrashed()->where('email', $data['email'])->first();
        if ($trashed) {
            $employee = DB::transaction(function () use ($trashed, $data) {
                $trashed->restore();
                $trashed->update($data);

                $trashedUsers = User::onlyTrashed()->where('employee_id', $trashed->id)->get();
                foreach ($trashedUsers as $trashedUser) {
                    $userSync = [
                        'name' => $trashed->name,
                        'department_id' => $trashed->department_id,
                    ];
                    $emailTaken = User::withTrashed()
                        ->where('id', '!=', $trashedUser->id)
                        ->where('email', $trashed->email)
                        ->exists();
                    if (! $emailTaken) {
                        $userSync['email'] = $trashed->email;
                    }
                    $trashedUser->update($userSync);
                }

                return $trashed;
            });
        } else {
            $employee = Employee::create($data);
        }

        ActivityLogger::log(
            'CREATE_EMPLOYEE',
            "Menambahkan master pegawai: {$employee->name} ({$employee->email})"
        );

        return redirect()->route('employees.index')
            ->with('success', "Pegawai '{$employee->name}' berhasil ditambahkan ke master data.");
    }

    /**
     * Update the specified employee.
     */
    public function update(EmployeeRequest $request, Employee $employee): RedirectResponse
    {
        if (Auth::user()?->role !== 'super_admin') {
            abort(403, 'Akses Ditolak.');
        }

        $data = $request->validated();

        if (isset($data['email']) && $data['email'] !== $employee->email) {
            if (Employee::onlyTrashed()->where('email', $data['email'])->exists()) {
                return back()->withErrors([
                    'email' => "Alamat email '{$data['email']}' sudah tercatat dalam arsip pegawai yang dihapus.",
                ]);
            }
        }

        DB::transaction(function () use ($employee, $data) {
            $employee->update($data);

            // Single Source of Truth: sinkronkan perubahan nama, email, & departemen ke akun pengguna tertaut
            User::withTrashed()
                ->where('employee_id', $employee->id)
                ->update([
                    'name' => $employee->name,
                    'email' => $employee->email,
                    'department_id' => $employee->department_id,
                ]);
        });

        ActivityLogger::log(
            'UPDATE_EMPLOYEE',
            "Memperbarui data master pegawai: {$employee->name} ({$employee->email})"
        );

        return redirect()->back()
            ->with('success', "Data pegawai '{$employee->name}' berhasil diperbarui.");
    }

    /**
     * Remove the specified employee (Soft Delete).
     */
    public function destroy(Employee $employee): RedirectResponse
    {
        if (Auth::user()?->role !== 'super_admin') {
            abort(403, 'Akses Ditolak.');
        }

        $linkedUsers = User::where('employee_id', $employee->id)->get();
        if ($linkedUsers->contains(fn (User $u) => $u->id === Auth::id())) {
            return redirect()->back()
                ->with('error', 'Anda tidak dapat menghapus data pegawai yang tertaut dengan akun Anda yang sedang aktif.');
        }

        $name = $employee->name;

        DB::transaction(function () use ($employee, $linkedUsers) {
            $employee->delete();

            // Nonaktifkan (soft-delete) akun pengguna tertaut, cabut PJS, dan hapus sesi aktifnya
            foreach ($linkedUsers as $linkedUser) {
                $linkedUser->forceFill([
                    'is_pjs' => false,
                    'pjs_role' => null,
                    'pjs_start_date' => null,
                    'pjs_end_date' => null,
                ])->save();
                $linkedUser->delete();

                if (Schema::hasTable('sessions')) {
                    DB::table('sessions')->where('user_id', $linkedUser->id)->delete();
                }
            }
        });

        ActivityLogger::log(
            'DELETE_EMPLOYEE',
            "Menghapus data master pegawai: {$name}"
        );

        return redirect()->back()
            ->with('success', "Pegawai '{$name}' berhasil dihapus dari master data.");
    }
}

