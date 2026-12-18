<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    public const DEFAULT_COMMISSIONER_NAME = 'H. Heriyanto, S.H';

    /**
     * Resolve formal signer name for official PDF documents.
     * Prevents email addresses or generic system names (e.g., superadmin@bsp.co.id / Super Admin) from ever printing on PDFs.
     */
    public static function resolveFormalSignerName(?string $rawName, ?string $role = null): string
    {
        $name = trim((string) ($rawName ?? ''));
        $lower = strtolower($name);
        $genericNames = [
            '',
            'superadmin',
            'super admin',
            'super administrator',
            'super administrator komisaris',
            'super admin komisaris',
            'komisaris',
            'administrator',
            'admin',
            'pengguna sistem',
            'h. heriyanto, sh',
        ];

        if ($name === '' || str_contains($name, '@') || in_array($lower, $genericNames, true)) {
            return self::DEFAULT_COMMISSIONER_NAME;
        }

        if ($role === 'super_admin' && str_contains($lower, 'super')) {
            return self::DEFAULT_COMMISSIONER_NAME;
        }

        return $name;
    }

    /**
     * Return formal signer name for this user instance.
     */
    public function getFormalSignerName(): string
    {
        return self::resolveFormalSignerName($this->name, $this->role);
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'employee_id',
        'name',
        'email',
        'password',
        'department_id',
        'role',
        'is_pjs',
        'has_custom_permissions',
        'pjs_role',
        'pjs_start_date',
        'pjs_end_date',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $appends = [
        'is_pjs_active',
        'position',
        'is_department_scoped',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_pjs' => 'boolean',
            'has_custom_permissions' => 'boolean',
            'pjs_start_date' => 'date:Y-m-d',
            'pjs_end_date' => 'date:Y-m-d',
        ];
    }

    /**
     * Determine if PJS role is currently active within valid assignment period.
     */
    public function getIsPjsActiveAttribute(): bool
    {
        if ($this->role === 'super_admin' || $this->isDepartmentScoped()) {
            return false;
        }

        if (! $this->is_pjs || empty($this->pjs_role)) {
            return false;
        }

        $today = now()->format('Y-m-d');

        if ($this->pjs_start_date && $today < $this->pjs_start_date->format('Y-m-d')) {
            return false;
        }

        if ($this->pjs_end_date && $today > $this->pjs_end_date->format('Y-m-d')) {
            return false;
        }

        return true;
    }

    /**
     * Permissions assigned to this user via pivot table.
     */
    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'user_permissions')
            ->withTimestamps();
    }

    /**
     * Canonical default permission preset for each system role.
     *
     * @return array<int, string>
     */
    public static function defaultPermissionsForRole(string $role): array
    {
        $all = [
            'read_kpi', 'create_kpi', 'update_kpi', 'delete_kpi',
            'read_sop', 'create_sop', 'update_sop', 'delete_sop',
            'read_letters_internal', 'create_letters_internal', 'update_letters_internal', 'delete_letters_internal',
            'read_letters_external', 'create_letters_external', 'update_letters_external', 'delete_letters_external',
            'approve_letter',
            'read_disposition', 'create_disposition', 'update_disposition', 'delete_disposition',
            'read_meeting', 'create_meeting', 'update_meeting', 'delete_meeting',
            'read_minutes', 'create_minutes', 'update_minutes', 'delete_minutes',
            'read_activity_log',
        ];

        return match ($role) {
            'super_admin' => $all,
            'manager_spi' => [
                'read_kpi', 'create_kpi', 'update_kpi', 'delete_kpi',
                'read_sop',
                'read_letters_internal',
                'read_letters_external', 'update_letters_external',
                'approve_letter',
                'read_disposition', 'create_disposition', 'update_disposition', 'delete_disposition',
                'read_meeting', 'create_meeting', 'update_meeting', 'delete_meeting',
                'read_minutes', 'create_minutes', 'update_minutes', 'delete_minutes',
            ],
            'auditor' => [
                'read_kpi',
                'read_sop',
                'read_letters_internal', 'create_letters_internal', 'update_letters_internal', 'delete_letters_internal',
                'read_letters_external', 'create_letters_external', 'update_letters_external', 'delete_letters_external',
                'read_disposition', 'update_disposition',
                'read_meeting',
                'read_minutes', 'create_minutes', 'update_minutes',
            ],
            'auditee' => [
                'read_kpi',
                'read_sop',
                'read_letters_internal',
                'read_letters_external', 'update_letters_external',
                'read_disposition', 'update_disposition',
                'read_meeting',
                'read_minutes',
            ],
            default => MasterRole::withTrashed()->where('code', $role)->value('access_scope') === MasterRole::SCOPE_DEPARTMENT_ONLY
                ? [
                    'read_kpi',
                    'read_sop',
                    'read_letters_internal',
                    'read_letters_external', 'update_letters_external',
                    'read_disposition', 'update_disposition',
                    'read_meeting',
                    'read_minutes',
                ]
                : [],
        };
    }

    /**
     * Determine whether this user's role is isolated to their own department (PIC Unit Kerja).
     */
    public function isDepartmentScoped(): bool
    {
        if ($this->role === 'super_admin') {
            return false;
        }

        $scope = $this->relationLoaded('masterRole')
            ? $this->getRelation('masterRole')?->access_scope
            : MasterRole::withTrashed()->where('code', $this->role)->value('access_scope');

        if ($scope !== null) {
            return $scope === MasterRole::SCOPE_DEPARTMENT_ONLY;
        }

        return $this->role === 'auditee';
    }

    public function getIsDepartmentScopedAttribute(): bool
    {
        return $this->isDepartmentScoped();
    }

    /**
     * Populate user_permissions with the default role preset and enable strict matrix mode.
     */
    public function syncDefaultRolePermissions(): void
    {
        if ($this->role === 'super_admin') {
            return;
        }

        $presetNames = self::defaultPermissionsForRole((string) $this->role);
        $ids = Permission::whereIn('name', $presetNames)
            ->where('module', '!=', 'master_data')
            ->pluck('id')
            ->all();

        $this->permissions()->sync($ids);
        $this->forceFill(['has_custom_permissions' => true])->save();
        $this->unsetRelation('permissions');
    }

    /**
     * Compute effective permission names for this user.
     * - Super Admin always holds all permissions.
     * - When has_custom_permissions is true, permissions come STRICTLY from user_permissions pivot
     *   (plus temporary manager_spi preset while PJS is active).
     * - When has_custom_permissions is false, fallback merges default role preset with any pivot grants.
     *
     * @return array<int, string>
     */
    public function effectivePermissionNames(): array
    {
        if ($this->role === 'super_admin') {
            return self::defaultPermissionsForRole('super_admin');
        }

        $pivotNames = $this->relationLoaded('permissions')
            ? $this->getRelation('permissions')->pluck('name')->all()
            : $this->permissions()->pluck('name')->all();

        $effective = $this->has_custom_permissions
            ? $pivotNames
            : array_merge(self::defaultPermissionsForRole((string) $this->role), $pivotNames);

        if ($this->is_pjs_active && ! $this->isDepartmentScoped() && ! empty($this->pjs_role) && ! in_array($this->pjs_role, ['super_admin', 'auditee'], true)) {
            $effective = array_merge($effective, self::defaultPermissionsForRole('manager_spi'));
        }

        return array_values(array_unique($effective));
    }

    /**
     * Check if user has specific module permission.
     */
    public function hasPermission(string $permission): bool
    {
        if ($this->role === 'super_admin') {
            return true;
        }

        $aliases = [
            'letters.approve' => 'approve_letter',
            'dispositions.manage' => 'create_disposition',
            'meetings.manage' => 'create_meeting',
            'kpis.manage' => 'create_kpi',
        ];
        $candidates = array_values(array_unique([$permission, $aliases[$permission] ?? $permission]));
        $effective = $this->effectivePermissionNames();

        foreach ($candidates as $candidate) {
            if (in_array($candidate, $effective, true)) {
                return true;
            }
        }

        return false;
    }

    public function getPositionAttribute(): ?string
    {
        return $this->employee?->position;
    }

    public function getDepartmentIdAttribute($value): ?int
    {
        if (! empty($this->attributes['employee_id']) && $this->employee) {
            return $this->employee->department_id !== null
                ? (int) $this->employee->department_id
                : null;
        }

        if ($value !== null) {
            return (int) $value;
        }

        return null;
    }

    public function masterRole(): BelongsTo
    {
        return $this->belongsTo(MasterRole::class, 'role', 'code')->withTrashed();
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class)->withTrashed();
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class)->withTrashed();
    }

    public function masterDocuments(): HasMany
    {
        return $this->hasMany(MasterDocument::class, 'created_by');
    }

    public function letters(): HasMany
    {
        return $this->hasMany(Letter::class, 'created_by');
    }

    public function dispositionsGiven(): HasMany
    {
        return $this->hasMany(Disposition::class, 'from_user_id');
    }

    public function dispositionsReceived(): HasMany
    {
        return $this->hasMany(Disposition::class, 'to_user_id');
    }

    public function meetings(): HasMany
    {
        return $this->hasMany(Meeting::class, 'created_by');
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }
}
