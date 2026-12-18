<?php

namespace App\Http\Controllers;

use App\Services\ActivityLogger;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class GuideController extends Controller
{
    /**
     * Display the interactive in-app E-Book System Guide.
     */
    public function index(): InertiaResponse
    {
        return Inertia::render('Guide/Index');
    }

    /**
     * Download the role-aware E-Book System Guide as an official PDF.
     */
    public function downloadPdf(): HttpResponse
    {
        $jsonPath = resource_path('js/Data/ebookGuideData.json');
        $rawData = json_decode(file_get_contents($jsonPath), true, 512, JSON_THROW_ON_ERROR);

        $isSuperAdmin = Auth::user()?->role === 'super_admin';
        $chapters = array_values(array_filter(
            $rawData,
            static fn (array $item): bool => empty($item['superAdminOnly']) || $isSuperAdmin
        ));

        $bspLogoPath = public_path('images/Logo_BSP_TOk-removebg-preview.png');
        if (! file_exists($bspLogoPath)) {
            $bspLogoPath = public_path('images/logo.png');
        }
        $bspLogoBase64 = file_exists($bspLogoPath) ? base64_encode(file_get_contents($bspLogoPath)) : null;

        $skkLogoPath = public_path('images/skkmigas.png');
        $skkLogoBase64 = file_exists($skkLogoPath) ? base64_encode(file_get_contents($skkLogoPath)) : null;

        ActivityLogger::log(
            'DOWNLOAD_GUIDE_PDF',
            'Mengunduh E-Book Panduan Penggunaan Sistem (PDF)'
        );

        $pdf = Pdf::loadView('pdf.guide', [
            'chapters' => $chapters,
            'totalChapters' => count($chapters),
            'isSuperAdmin' => $isSuperAdmin,
            'skkLogoBase64' => $skkLogoBase64,
            'bspLogoBase64' => $bspLogoBase64,
            'downloadedBy' => Auth::user() ? Auth::user()->getFormalSignerName() : \App\Models\User::DEFAULT_COMMISSIONER_NAME,
            'downloadedAt' => now()->locale('id')->isoFormat('D MMMM Y, HH:mm') . ' WIB',
        ])->setPaper('a4', 'portrait');

        return $pdf->download('E-Book_Panduan_Sistem_Komisaris_PT_BSP.pdf');
    }
}
