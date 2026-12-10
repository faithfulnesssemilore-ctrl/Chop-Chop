<?php

namespace App\Http\Controllers;

use App\Mail\ReceiptGenerated;
use App\Models\Order;
use App\Services\ReceiptService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReceiptController extends Controller
{
    public function download(Request $request, Order $order, ReceiptService $receipts): BinaryFileResponse
    {
        $this->authorizeOrderAccess($request, $order);
        abort_unless($order->payment?->status === 'paid', 404);

        $receipt = $receipts->ensureForPaidOrder($order);
        abort_unless(is_string($receipt->pdf_path) && Storage::disk('local')->exists($receipt->pdf_path), 404);

        return response()->download(
            Storage::disk('local')->path($receipt->pdf_path),
            $receipt->receipt_number.'.pdf',
            ['Content-Type' => 'application/pdf'],
        );
    }

    public function adminDownload(Order $order, ReceiptService $receipts): BinaryFileResponse
    {
        abort_unless($order->payment?->status === 'paid', 404);
        $receipt = $receipts->ensureForPaidOrder($order);
        abort_unless(is_string($receipt->pdf_path) && Storage::disk('local')->exists($receipt->pdf_path), 404);

        return response()->download(
            Storage::disk('local')->path($receipt->pdf_path),
            $receipt->receipt_number.'.pdf',
            ['Content-Type' => 'application/pdf'],
        );
    }

    public function resend(Order $order, ReceiptService $receipts): RedirectResponse
    {
        abort_unless($order->payment?->status === 'paid', 404);
        $receipt = $receipts->ensureForPaidOrder($order);

        Mail::to($order->customer_email)->send(new ReceiptGenerated($receipt));
        $receipt->update(['emailed_at' => now()]);

        return back()->with('status', 'Receipt emailed to '.$order->customer_email.'.');
    }

    private function authorizeOrderAccess(Request $request, Order $order): void
    {
        if ($order->user_id !== null) {
            abort_unless($request->user()?->can('view', $order), 404);

            return;
        }

        abort_unless(hash_equals($order->cart_session_id, $request->session()->getId()), 404);
    }
}
