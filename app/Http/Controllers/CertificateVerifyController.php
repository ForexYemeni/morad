<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * التحقق العام من صحة الشهادات — بدون مصادقة.
 */
class CertificateVerifyController extends Controller
{
    public function show(string $serial)
    {
        $certificate = Certificate::with(['user', 'course'])
            ->where('serial', $serial)
            ->first();

        if (!$certificate) {
            return view('certificates.verify', [
                'certificate' => null,
                'serial' => $serial,
            ]);
        }

        return view('certificates.verify', [
            'certificate' => $certificate,
            'serial' => $serial,
        ]);
    }

    /**
     * تنزيل PDF الشهادة (عام إذا كانت سارية).
     */
    public function download(string $serial): BinaryFileResponse
    {
        $certificate = Certificate::where('serial', $serial)->firstOrFail();
        abort_unless($certificate->isValid(), 410, 'الشهادة ملغاة.');

        $absolutePath = app(\App\Services\CertificateService::class)->generatePdf($certificate);
        abort_if(!$absolutePath || !is_file($absolutePath), 500, 'تعذّر توليد ملف الشهادة.');

        return response()->download(
            $absolutePath,
            "certificate-{$serial}.pdf",
            ['Content-Type' => 'application/pdf']
        );
    }
}
