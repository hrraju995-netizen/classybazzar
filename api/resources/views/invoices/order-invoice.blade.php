<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $documentTitle ?? 'Order Invoice' }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&family=Inter:wght@400;500;600;700;800&family=Noto+Sans+Bengali:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js" defer></script>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            font-family: 'Inter', 'Hind Siliguri', 'Noto Sans Bengali', sans-serif;
            background: #f1f5f9;
            color: #0f172a;
            -webkit-font-smoothing: antialiased;
            line-height: 1.5;
        }
        .toolbar {
            position: sticky;
            top: 0;
            z-index: 50;
            background: #0f172a;
            color: #fff;
            padding: 12px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.18);
            flex-wrap: wrap;
        }
        .toolbar-title {
            font-size: 14px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .status-pill {
            font-size: 12px;
            font-weight: 600;
            padding: 4px 10px;
            border-radius: 999px;
            background: rgba(235, 110, 27, 0.2);
            color: #fdba74;
            display: none;
        }
        .toolbar-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .btn {
            border: none;
            cursor: pointer;
            font-family: inherit;
            font-size: 13px;
            font-weight: 600;
            padding: 8px 16px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            text-decoration: none;
            transition: opacity 0.15s ease, transform 0.1s ease;
        }
        .btn:hover { opacity: 0.92; }
        .btn:active { transform: scale(0.98); }
        .btn-primary {
            background: #eb6e1b;
            color: #fff;
        }
        .btn-secondary {
            background: #334155;
            color: #fff;
        }
        .pages-wrapper {
            padding: 24px 12px 48px;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 24px;
        }
        .invoice-sheet {
            width: 210mm;
            min-height: 285mm;
            background: #ffffff;
            border-radius: 6px;
            overflow: hidden;
            box-shadow: 0 8px 30px rgba(15, 23, 42, 0.08);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
        }
        .top-accent {
            height: 8px;
            background: linear-gradient(90deg, #eb6e1b 0%, #f97316 100%);
            width: 100%;
        }
        .sheet-inner {
            padding: 28px 34px;
            flex: 1;
        }
        .header-card {
            background: #0f172a;
            color: #ffffff;
            border-radius: 10px;
            padding: 22px 26px;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 20px;
            margin-bottom: 22px;
        }
        .brand-title {
            font-size: 24px;
            font-weight: 800;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            color: #ffffff;
        }
        .brand-tagline {
            font-size: 12px;
            font-weight: 600;
            color: #fb923c;
            margin-top: 2px;
        }
        .brand-contact {
            margin-top: 10px;
            font-size: 11.5px;
            color: #cbd5e1;
            line-height: 1.55;
        }
        .invoice-meta {
            text-align: right;
            flex-shrink: 0;
        }
        .invoice-badge {
            font-size: 18px;
            font-weight: 800;
            color: #fb923c;
            letter-spacing: 0.6px;
        }
        .invoice-number {
            font-size: 14px;
            font-weight: 700;
            color: #ffffff;
            margin-top: 4px;
        }
        .invoice-submeta {
            font-size: 11.5px;
            color: #cbd5e1;
            margin-top: 3px;
        }
        .status-chip {
            display: inline-block;
            margin-top: 6px;
            padding: 2px 10px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            background: rgba(34, 197, 94, 0.18);
            color: #4ade80;
        }
        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
            margin-bottom: 22px;
        }
        .info-box {
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            background: #f8fafc;
            overflow: hidden;
        }
        .info-box-header {
            background: #f1f5f9;
            padding: 8px 14px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            color: #ea580c;
            border-bottom: 1px solid #e2e8f0;
        }
        .info-box-body {
            padding: 12px 14px;
            font-size: 12.5px;
            color: #1e293b;
        }
        .customer-name {
            font-size: 15px;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 5px;
            word-break: break-word;
        }
        .detail-line {
            margin-top: 4px;
            color: #334155;
            word-break: break-word;
        }
        .detail-line strong {
            color: #0f172a;
            font-weight: 600;
        }
        .kv-row {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            padding: 3.5px 0;
            font-size: 12px;
        }
        .kv-label {
            color: #64748b;
            flex-shrink: 0;
        }
        .kv-val {
            font-weight: 600;
            color: #0f172a;
            text-align: right;
            word-break: break-word;
        }
        table.items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            overflow: hidden;
        }
        table.items-table thead th {
            background: #1e293b;
            color: #ffffff;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            padding: 10px 12px;
            text-align: left;
        }
        table.items-table thead th.num,
        table.items-table tbody td.num {
            text-align: right;
        }
        table.items-table tbody tr {
            border-bottom: 1px solid #e2e8f0;
        }
        table.items-table tbody tr:nth-child(even) {
            background: #f8fafc;
        }
        table.items-table tbody td {
            padding: 10px 12px;
            font-size: 12.5px;
            color: #1e293b;
            vertical-align: top;
        }
        .item-title {
            font-weight: 600;
            color: #0f172a;
            word-break: break-word;
        }
        .item-variant {
            font-size: 11px;
            color: #64748b;
            margin-top: 2px;
        }
        .summary-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 20px;
            margin-top: 8px;
        }
        .note-box {
            flex: 1;
            max-width: 320px;
            background: #fffbeb;
            border: 1px solid #fde68a;
            border-radius: 8px;
            padding: 10px 14px;
            font-size: 12px;
        }
        .note-title {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            color: #b45309;
            margin-bottom: 4px;
        }
        .totals-box {
            width: 260px;
            margin-left: auto;
        }
        .totals-line {
            display: flex;
            justify-content: space-between;
            padding: 5px 8px;
            font-size: 13px;
            color: #334155;
        }
        .totals-line.discount {
            color: #15803d;
            font-weight: 600;
        }
        .grand-total {
            margin-top: 8px;
            background: #eb6e1b;
            color: #ffffff;
            border-radius: 8px;
            padding: 10px 14px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 15px;
            font-weight: 800;
        }
        .sheet-footer {
            padding: 14px 34px 20px;
            border-top: 1px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 11.5px;
            color: #64748b;
        }
        .sheet-footer strong {
            color: #0f172a;
        }

        /* Export & Print overrides */
        body.exporting-pdf {
            background: #ffffff;
        }
        body.exporting-pdf .pages-wrapper {
            padding: 0;
            gap: 0;
        }
        body.exporting-pdf .invoice-sheet {
            box-shadow: none;
            border-radius: 0;
            page-break-after: always;
            break-after: page;
        }
        body.exporting-pdf .invoice-sheet:last-child {
            page-break-after: auto;
            break-after: auto;
        }

        @media print {
            @page {
                size: A4 portrait;
                margin: 0;
            }
            body {
                background: #ffffff;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            .no-print {
                display: none !important;
            }
            .pages-wrapper {
                padding: 0 !important;
                gap: 0 !important;
                display: block !important;
            }
            .invoice-sheet {
                width: 100% !important;
                min-height: 296mm !important;
                box-shadow: none !important;
                border-radius: 0 !important;
                page-break-after: always;
                break-after: page;
            }
            .invoice-sheet:last-child {
                page-break-after: auto;
                break-after: auto;
            }
        }
    </style>
</head>
<body>
    <div class="toolbar no-print">
        <div class="toolbar-title">
            <span>{{ $documentTitle ?? 'Order Invoice' }}</span>
            <span id="pdfStatusPill" class="status-pill">Preparing PDF...</span>
        </div>
        <div class="toolbar-actions">
            <button type="button" class="btn btn-primary" onclick="downloadInvoicePdf()">
                ⬇ Download PDF
            </button>
            <button type="button" class="btn btn-secondary" onclick="window.print()">
                🖨 Print / Save as PDF
            </button>
        </div>
    </div>

    <div id="invoice-export-root" class="pages-wrapper">
        @foreach($orders as $order)
            @php
                $placedDate = $order->created_at ? $order->created_at->format('d M Y, h:i A') : now()->format('d M Y, h:i A');
                $paymentMethod = strtoupper((string) ($order->payment_method ?: 'COD'));
                if ($paymentMethod === 'COD') {
                    $paymentMethod = 'Cash on Delivery (COD)';
                }
                $paymentStatus = strtoupper((string) ($order->payment_status ?: 'pending'));
                $shippingAreaLabel = \App\Services\CartService::shippingAreaLabel((string) $order->shipping_area);
                $courierLabel = filled($order->carrier)
                    ? $order->carrier . (filled($order->tracking_code) ? ' (' . $order->tracking_code . ')' : '')
                    : (filled($order->courier) ? strtoupper($order->courier) . (filled($order->courier_consignment_id) ? ' (' . $order->courier_consignment_id . ')' : '') : 'Standard Delivery');
            @endphp
            <div class="invoice-sheet">
                <div>
                    <div class="top-accent"></div>
                    <div class="sheet-inner">
                        <div class="header-card">
                            <div>
                                <div class="brand-title">{{ $siteName }}</div>
                                <div class="brand-tagline">{{ $siteTagline ?: 'Official Order Invoice & Receipt' }}</div>
                                <div class="brand-contact">
                                    @if(filled($supportPhone) || filled($supportEmail))
                                        <div>{{ implode('  •  ', array_filter([$supportPhone, $supportEmail])) }}</div>
                                    @endif
                                    @if(filled($supportAddress))
                                        <div>{{ $supportAddress }}</div>
                                    @endif
                                </div>
                            </div>
                            <div class="invoice-meta">
                                <div class="invoice-badge">ORDER INVOICE</div>
                                <div class="invoice-number">Order #: {{ $order->order_number }}</div>
                                <div class="invoice-submeta">Date: {{ $placedDate }}</div>
                                <div class="status-chip">{{ $order->statusLabel() }}</div>
                            </div>
                        </div>

                        <div class="info-grid">
                            <div class="info-box">
                                <div class="info-box-header">Billing & Delivery Details</div>
                                <div class="info-box-body">
                                    <div class="customer-name">{{ $order->customer_name }}</div>
                                    <div class="detail-line"><strong>Phone:</strong> {{ $order->phone }}</div>
                                    @if(filled($order->email))
                                        <div class="detail-line"><strong>Email:</strong> {{ $order->email }}</div>
                                    @endif
                                    <div class="detail-line"><strong>Address:</strong> {{ $order->address }}</div>
                                </div>
                            </div>

                            <div class="info-box">
                                <div class="info-box-header">Order & Payment Information</div>
                                <div class="info-box-body">
                                    <div class="kv-row">
                                        <span class="kv-label">Payment Method:</span>
                                        <span class="kv-val">{{ $paymentMethod }}</span>
                                    </div>
                                    @if(filled($order->transaction_id))
                                        <div class="kv-row">
                                            <span class="kv-label">Transaction ID:</span>
                                            <span class="kv-val">{{ $order->transaction_id }}</span>
                                        </div>
                                    @endif
                                    @if(filled($order->payment_number))
                                        <div class="kv-row">
                                            <span class="kv-label">Sender Number:</span>
                                            <span class="kv-val">{{ $order->payment_number }}</span>
                                        </div>
                                    @endif
                                    <div class="kv-row">
                                        <span class="kv-label">Payment Status:</span>
                                        <span class="kv-val">{{ $paymentStatus }}</span>
                                    </div>
                                    <div class="kv-row">
                                        <span class="kv-label">Delivery Zone:</span>
                                        <span class="kv-val">{{ $shippingAreaLabel }}</span>
                                    </div>
                                    <div class="kv-row">
                                        <span class="kv-label">Courier / Track:</span>
                                        <span class="kv-val">{{ $courierLabel }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <table class="items-table">
                            <thead>
                                <tr>
                                    <th style="width: 38px;">#</th>
                                    <th>Product Description</th>
                                    <th style="width: 90px;">Type</th>
                                    <th class="num" style="width: 60px;">Qty</th>
                                    <th class="num" style="width: 110px;">Unit Price</th>
                                    <th class="num" style="width: 120px;">Line Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($order->items as $idx => $item)
                                    <tr>
                                        <td>{{ $idx + 1 }}</td>
                                        <td>
                                            <div class="item-title">{{ $item->title }}</div>
                                            @if(filled($item->variant_name))
                                                <div class="item-variant">
                                                    Variation: {{ $item->variant_name }}
                                                    @if(filled($item->variant_sku))
                                                        (SKU: {{ $item->variant_sku }})
                                                    @endif
                                                </div>
                                            @endif
                                        </td>
                                        <td>{{ $item->pricing_type === 'wholesale' ? 'Wholesale' : 'Retail' }}</td>
                                        <td class="num"><strong>{{ $item->quantity }}</strong></td>
                                        <td class="num">৳{{ number_format(\App\Support\Money::toTaka((int) $item->price), 2) }}</td>
                                        <td class="num"><strong>৳{{ number_format(\App\Support\Money::toTaka((int) $item->subtotal), 2) }}</strong></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>

                        <div class="summary-row">
                            @if(filled($order->note))
                                <div class="note-box">
                                    <div class="note-title">Customer Note</div>
                                    <div>{{ $order->note }}</div>
                                </div>
                            @else
                                <div></div>
                            @endif

                            <div class="totals-box">
                                <div class="totals-line">
                                    <span>Subtotal:</span>
                                    <strong>৳{{ number_format(\App\Support\Money::toTaka((int) $order->subtotal), 2) }}</strong>
                                </div>
                                <div class="totals-line">
                                    <span>Shipping ({{ $shippingAreaLabel }}):</span>
                                    <strong>৳{{ number_format(\App\Support\Money::toTaka((int) $order->shipping_charge), 2) }}</strong>
                                </div>
                                @if((int) $order->discount > 0)
                                    <div class="totals-line discount">
                                        <span>Discount{{ filled($order->coupon_code) ? ' (' . $order->coupon_code . ')' : '' }}:</span>
                                        <span>- ৳{{ number_format(\App\Support\Money::toTaka((int) $order->discount), 2) }}</span>
                                    </div>
                                @endif
                                <div class="grand-total">
                                    <span>GRAND TOTAL</span>
                                    <span>৳{{ number_format(\App\Support\Money::toTaka((int) $order->total), 2) }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="sheet-footer">
                    <div>
                        <strong>Thank you for shopping with {{ $siteName }}!</strong><br>
                        Keep this invoice for your records and warranty reference.
                    </div>
                    <div style="text-align: right;">
                        Generated: {{ now()->format('d M Y, h:i A') }}<br>
                        <strong>Order ID: {{ $order->order_number }}</strong>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <script>
        const pdfFilename = @json($filename ?? 'Invoice.pdf');
        const shouldAutoDownload = @json((bool) ($autoDownload ?? false));

        async function downloadInvoicePdf() {
            const pill = document.getElementById('pdfStatusPill');
            if (pill) {
                pill.style.display = 'inline-block';
                pill.textContent = 'Generating Bengali/UTF-8 PDF...';
            }

            if (document.fonts && document.fonts.ready) {
                try { await document.fonts.ready; } catch (e) {}
            }

            if (typeof window.html2pdf === 'undefined') {
                window.print();
                return;
            }

            const element = document.getElementById('invoice-export-root');
            document.body.classList.add('exporting-pdf');

            try {
                await window.html2pdf()
                    .set({
                        margin: 0,
                        filename: pdfFilename,
                        image: { type: 'jpeg', quality: 0.98 },
                        html2canvas: { scale: 2, useCORS: true, letterRendering: true, scrollY: 0 },
                        jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' },
                        pagebreak: { mode: ['css', 'legacy'] }
                    })
                    .from(element)
                    .save();

                if (pill) {
                    pill.textContent = 'PDF Downloaded ✓';
                }
            } catch (err) {
                console.error(err);
                window.print();
            } finally {
                document.body.classList.remove('exporting-pdf');
            }
        }

        if (shouldAutoDownload) {
            window.addEventListener('load', function () {
                setTimeout(downloadInvoicePdf, 350);
            });
        }
    </script>
</body>
</html>
