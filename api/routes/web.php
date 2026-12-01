<?php

use App\Models\Order;
use App\Services\OrderInvoicePdfService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/admin/orders/bulk-invoices', function (Request $request, OrderInvoicePdfService $pdf) {
        abort_unless($request->user()?->canAccessAdminOrders(), 403);

        $ids = array_values(array_filter(array_map('intval', explode(',', (string) $request->query('ids', '')))));
        $orders = $ids !== []
            ? Order::query()->with('items')->whereIn('id', $ids)->orderByDesc('id')->get()
            : collect();

        return $pdf->multiResponse($orders, $request->boolean('inline'));
    })->name('admin.orders.bulk-invoices');

    Route::get('/admin/orders/{order}/invoice-pdf', function (Request $request, Order $order, OrderInvoicePdfService $pdf) {
        abort_unless($request->user()?->canAccessAdminOrders(), 403);

        return $pdf->response($order, $request->boolean('inline'));
    })->name('admin.orders.invoice-pdf');
});
