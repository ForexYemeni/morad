<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PaymentReceiptController extends Controller
{
    /** تحميل إيصال الدفع — للإدارة ومالك الدورة والطالب صاحب الدفعة فقط. */
    public function show(Request $request, Payment $payment): BinaryFileResponse
    {
        $user = $request->user();
        abort_unless($user, 403);

        $isOwner = $payment->user_id === $user->id;
        $isCourseOwner = $payment->course?->instructor_id === $user->id;
        $isAdmin = $user->isAdmin();

        abort_unless($isOwner || $isCourseOwner || $isAdmin, 403);

        $path = $payment->receipt_path;
        abort_unless(Storage::disk('local')->exists($path), 404);

        $absolute = Storage::disk('local')->path($path);

        return response()->download($absolute, 'receipt-payment-'.$payment->id.'.jpg', [
            'Content-Type' => Storage::disk('local')->mimeType($path) ?: 'image/jpeg',
        ]);
    }
}
