<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\InvoiceService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InvoiceController extends Controller
{
    public function downloadForAccount(Request $request, Order $order, InvoiceService $invoices): StreamedResponse
    {
        if ((int) $order->user_id !== (int) $request->user()?->id) {
            abort(403, 'You are not allowed to download this invoice.');
        }

        return $invoices->downloadStream($order);
    }

    public function downloadSigned(Order $order, InvoiceService $invoices): StreamedResponse
    {
        return $invoices->downloadStream($order);
    }
}
