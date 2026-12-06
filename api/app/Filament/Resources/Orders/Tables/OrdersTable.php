<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Models\Order;
use App\Models\Setting;
use App\Services\CartService;
use App\Services\Couriers\CourierException;
use App\Services\Couriers\CourierManager;
use App\Services\Couriers\PathaoCourier;
use App\Services\OrderInvoicePdfService;
use App\Services\OrderService;
use App\Support\Media;
use App\Support\Money;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\HtmlString;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('preview')
                    ->label('')
                    ->state(function (Order $record): ?string {
                        $item = $record->items()->with(['variant', 'product'])->first();
                        if (!$item) {
                            return null;
                        }

                        return Media::url(
                            $item->thumbnail
                            ?: $item->variant?->image
                            ?: $item->product?->thumbnail
                        );
                    })
                    ->square()
                    ->size(44)
                    ->extraImgAttributes(['class' => 'rounded-lg object-cover'])
                    ->defaultImageUrl('https://placehold.co/44x44?text=Order'),

                TextColumn::make('order_number')
                    ->label('Order #')
                    ->searchable()
                    ->copyable()
                    ->color('primary')
                    ->weight('bold'),

                TextColumn::make('customer_name')
                    ->label('Customer')
                    ->searchable()
                    ->weight('medium')
                    ->description(fn($record) => $record->phone),

                TextColumn::make('items_count')
                    ->label('Items')
                    ->badge()
                    ->color('gray')
                    ->counts('items'),

                TextColumn::make('total')
                    ->weight('bold')
                    ->color('success')
                    ->sortable()
                    ->formatStateUsing(fn($state) => Money::format((int) $state)),

                TextColumn::make('shipping_area')
                    ->label('Area')
                    ->badge()
                    ->color(fn($state) => $state === 'inside' ? 'info' : 'warning')
                    ->formatStateUsing(fn($state) => CartService::shippingAreaLabel((string) $state))
                    ->toggleable(),

                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn($state) => Order::STATUS_LABELS[$state] ?? $state)
                    ->color(fn(string $state) => match ($state) {
                        'pending' => 'gray',
                        'confirmed', 'processing' => 'info',
                        'in_transit', 'out_for_delivery' => 'warning',
                        'delivered' => 'success',
                        'cancelled', 'returned' => 'danger',
                        default => 'gray',
                    }),

                TextColumn::make('payment_method')
                    ->label('Payment')
                    ->badge()
                    ->formatStateUsing(fn($state) => strtoupper((string) $state))
                    ->description(fn(Order $record) => $record->transaction_id ? "Trx: {$record->transaction_id}" : ($record->payment_number ? "From: {$record->payment_number}" : null))
                    ->toggleable(),

                TextColumn::make('courier')
                    ->badge()
                    ->placeholder('Not sent')
                    ->description(fn($record) => $record->courier_consignment_id)
                    ->toggleable(),

                TextColumn::make('created_at')
                    ->label('Placed')
                    ->dateTime('d M Y, h:i A')
                    ->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->options(Order::STATUS_LABELS)
                    ->multiple(),

                SelectFilter::make('shipping_area')
                    ->options(['inside' => 'Inside Dhaka', 'outside' => 'Outside Dhaka']),

                Filter::make('wholesale')
                    ->label('Contains wholesale items')
                    ->query(fn($query) => $query->whereHas('items', fn($items) => $items->where('pricing_type', 'wholesale'))),
            ])
            ->recordActions([
                ViewAction::make(),

                Action::make('downloadPdf')
                    ->label('Invoice PDF')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('info')
                    ->url(fn(Order $record): string => route('admin.orders.invoice-pdf', ['order' => $record]))
                    ->openUrlInNewTab(),

                Action::make('fraudCheck')
                    ->label('Fraud Check')
                    ->icon('heroicon-o-shield-check')
                    ->color('warning')
                    ->modalHeading(fn(Order $record): string => 'Courier Fraud & Delivery Check — ' . $record->phone)
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Close')
                    ->schema([
                        Placeholder::make('fraud_report')
                            ->hiddenLabel()
                            ->content(fn(Order $record): HtmlString => self::renderFraudReportHtml(
                                app(CourierManager::class)->fraudReport((string) $record->phone)
                            )),
                    ]),

                self::makeSendToCourierAction(),

                Action::make('updateStatus')
                    ->label('Update status')
                    ->icon('heroicon-o-truck')
                    ->color('primary')
                    ->schema([
                        Select::make('status')
                            ->label('New status')
                            ->options(Order::STATUS_LABELS)
                            ->required()
                            ->default(fn($record) => $record->status),

                        TextInput::make('carrier')
                            ->label('Courier')
                            ->placeholder('Steadfast / Pathao / RedX')
                            ->default(fn($record) => $record->carrier),

                        TextInput::make('tracking_code')
                            ->label('Consignment ID')
                            ->default(fn($record) => $record->tracking_code),

                        Textarea::make('description')
                            ->label('Note for the customer')
                            ->rows(2)
                            ->helperText('Shown on the order tracking page.'),
                    ])
                    ->action(function (Order $record, array $data, OrderService $orders) {
                        $record->fill(array_filter([
                            'carrier' => $data['carrier'] ?? null,
                            'tracking_code' => $data['tracking_code'] ?? null,
                        ]))->save();

                        $orders->updateStatus($record, $data['status'], $data['description'] ?? null);
                    })
                    ->successNotificationTitle('Order status updated'),

                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkAction::make('deleteSelectedOrders')
                    ->label('Delete Selected')
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->button()
                    ->requiresConfirmation()
                    ->modalHeading('Delete selected orders?')
                    ->modalDescription('Are you sure you want to permanently delete all selected orders?')
                    ->modalSubmitActionLabel('Yes, Delete All Selected')
                    ->action(function (Collection $records): void {
                        $ids = $records->pluck('id')->all();
                        if ($ids !== []) {
                            Order::query()->whereIn('id', $ids)->delete();
                            Notification::make()->success()->title(count($ids) . ' order(s) deleted')->send();
                        }
                    })
                    ->deselectRecordsAfterCompletion(),

                BulkActionGroup::make([
                    BulkAction::make('bulkDownloadInvoices')
                        ->label('Download Invoices (PDF)')
                        ->icon('heroicon-o-arrow-down-tray')
                        ->color('info')
                        ->action(function (Collection $records) {
                            $ids = $records->pluck('id')->implode(',');

                            return redirect()->to(route('admin.orders.bulk-invoices', ['ids' => $ids]));
                        })
                        ->deselectRecordsAfterCompletion(),

                    BulkAction::make('bulkSendToCourier')
                        ->label('Send to Courier (Pathao / Steadfast)')
                        ->icon('heroicon-o-paper-airplane')
                        ->color('success')
                        ->schema([
                            Select::make('courier')
                                ->label('Select Courier')
                                ->options(function () {
                                    $available = app(CourierManager::class)->available();

                                    return count($available) > 0
                                        ? $available
                                        : ['steadfast' => 'Steadfast (configure API key in Settings)', 'pathao' => 'Pathao (configure API key in Settings)'];
                                })
                                ->live()
                                ->native(false)
                                ->required(),

                            Select::make('delivery_type')
                                ->label('Pathao Delivery Type')
                                ->options(PathaoCourier::DELIVERY_TYPES)
                                ->default(fn () => (int) (Setting::get('courier.pathao.delivery_type') ?: 48))
                                ->native(false)
                                ->visible(fn ($get) => $get('courier') === 'pathao'),

                            TextInput::make('weight')
                                ->label('Parcel Weight (kg)')
                                ->numeric()
                                ->suffix('kg')
                                ->minValue(0.5)
                                ->maxValue(10)
                                ->step(0.5)
                                ->default(fn () => (float) (Setting::get('courier.pathao.default_weight') ?: 0.5))
                                ->helperText('Recipient City & Zone are auto-detected for each order from the customer address.')
                                ->visible(fn ($get) => $get('courier') === 'pathao'),
                        ])
                        ->requiresConfirmation()
                        ->modalHeading('Send selected orders to courier')
                        ->modalDescription('All eligible orders will be pushed to the chosen courier and marked as In Transit. Orders already sent or cancelled/delivered will be skipped.')
                        ->action(function (Collection $records, array $data, CourierManager $couriers): void {
                            $available = $couriers->available();
                            if (!isset($available[$data['courier']])) {
                                Notification::make()->danger()
                                    ->title('Courier not configured')
                                    ->body('Please enable and enter API credentials for ' . ucfirst($data['courier']) . ' in Settings -> Integrations first.')
                                    ->persistent()
                                    ->send();

                                return;
                            }

                            $sent = 0;
                            $skipped = 0;
                            $errors = [];

                            foreach ($records as $order) {
                                if (filled($order->courier_consignment_id) || in_array($order->status, ['cancelled', 'returned', 'delivered'], true)) {
                                    $skipped++;
                                    continue;
                                }

                                try {
                                    $couriers->send($order, $data['courier'], [
                                        'delivery_type' => $data['delivery_type'] ?? null,
                                        'weight' => $data['weight'] ?? null,
                                    ]);
                                    $sent++;
                                } catch (CourierException $e) {
                                    $errors[] = "{$order->order_number}: {$e->getMessage()}";
                                } catch (\Throwable $e) {
                                    $errors[] = "{$order->order_number}: {$e->getMessage()}";
                                }
                            }

                            if ($sent > 0) {
                                Notification::make()->success()
                                    ->title("{$sent} order(s) sent to " . ucfirst($data['courier']))
                                    ->body($skipped > 0 ? "{$skipped} already sent or ineligible order(s) were skipped." : null)
                                    ->send();
                            }

                            if (count($errors) > 0) {
                                Notification::make()->danger()
                                    ->title(count($errors) . ' order(s) failed to send')
                                    ->body(implode("\n", array_slice($errors, 0, 5)))
                                    ->persistent()
                                    ->send();
                            } elseif ($sent === 0) {
                                Notification::make()->warning()
                                    ->title('No eligible orders sent')
                                    ->body("{$skipped} selected order(s) were already sent or cancelled/delivered.")
                                    ->send();
                            }
                        })
                        ->deselectRecordsAfterCompletion(),

                    BulkAction::make('bulkUpdateStatus')
                        ->label('Update Status')
                        ->icon('heroicon-o-truck')
                        ->color('primary')
                        ->schema([
                            Select::make('status')
                                ->label('New status')
                                ->options(Order::STATUS_LABELS)
                                ->required(),

                            Textarea::make('description')
                                ->label('Note for customers (optional)')
                                ->rows(2),
                        ])
                        ->action(function (Collection $records, array $data, OrderService $orders): void {
                            foreach ($records as $record) {
                                $orders->updateStatus($record, $data['status'], $data['description'] ?? null);
                            }

                            Notification::make()->success()
                                ->title($records->count() . ' order(s) updated to ' . (Order::STATUS_LABELS[$data['status']] ?? $data['status']))
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),

                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function makeSendToCourierAction(): Action
    {
        return Action::make('sendToCourier')
            ->label('Send to courier')
            ->icon('heroicon-o-paper-airplane')
            ->color('success')
            ->visible(fn (Order $record): bool => blank($record->courier_consignment_id)
                && ! in_array($record->status, ['cancelled', 'returned', 'delivered'], true))
            ->schema([
                Placeholder::make('customer_address_preview')
                    ->label('Customer Shipping Address')
                    ->content(fn (Order $record): HtmlString => new HtmlString(
                        '<div style="padding:10px 12px;border-radius:8px;background:rgba(148,163,184,0.12);font-size:13px;line-height:1.45;">'
                        .'<strong>'.e((string) $record->customer_name).'</strong> — '.e((string) $record->phone).'<br>'
                        .e((string) $record->address)
                        .'</div>'
                    )),

                Select::make('courier')
                    ->label('Courier')
                    ->options(function (): array {
                        $available = app(CourierManager::class)->available();

                        return count($available) > 0
                            ? $available
                            : [
                                'steadfast' => 'Steadfast (configure API key in Courier API settings)',
                                'pathao' => 'Pathao (configure API key in Courier API settings)',
                            ];
                    })
                    ->default(function (): ?string {
                        $available = app(CourierManager::class)->available();

                        return array_key_first($available);
                    })
                    ->live()
                    ->native(false)
                    ->required(),

                Select::make('city_id')
                    ->label('Pathao Recipient City (Auto-detected from address)')
                    ->options(fn (): array => app(PathaoCourier::class)->cityOptions())
                    ->default(fn (Order $record): int => app(PathaoCourier::class)
                        ->resolveLocationFromAddress((string) $record->address, $record->shipping_area)['city_id'])
                    ->searchable()
                    ->native(false)
                    ->live()
                    ->afterStateUpdated(function ($set, $state): void {
                        $zones = app(PathaoCourier::class)->zoneOptions((int) ($state ?: 1));
                        $set('zone_id', array_key_first($zones) ?: 1);
                    })
                    ->visible(fn ($get): bool => $get('courier') === 'pathao'),

                Select::make('zone_id')
                    ->label('Pathao Recipient Zone (Auto-detected / Select area)')
                    ->options(fn ($get, Order $record): array => app(PathaoCourier::class)->zoneOptions(
                        (int) ($get('city_id') ?: app(PathaoCourier::class)->resolveLocationFromAddress((string) $record->address, $record->shipping_area)['city_id'])
                    ))
                    ->default(fn (Order $record): int => app(PathaoCourier::class)
                        ->resolveLocationFromAddress((string) $record->address, $record->shipping_area)['zone_id'])
                    ->searchable()
                    ->native(false)
                    ->visible(fn ($get): bool => $get('courier') === 'pathao'),

                Select::make('delivery_type')
                    ->label('Delivery Type')
                    ->options(PathaoCourier::DELIVERY_TYPES)
                    ->default(fn (): int => (int) (Setting::get('courier.pathao.delivery_type') ?: 48))
                    ->native(false)
                    ->visible(fn ($get): bool => $get('courier') === 'pathao'),

                TextInput::make('weight')
                    ->label('Parcel Weight (kg)')
                    ->numeric()
                    ->suffix('kg')
                    ->minValue(0.5)
                    ->maxValue(10)
                    ->step(0.5)
                    ->default(fn (): float => (float) (Setting::get('courier.pathao.default_weight') ?: 0.5))
                    ->visible(fn ($get): bool => $get('courier') === 'pathao'),
            ])
            ->modalDescription('A consignment will be created and the order marked as In Transit.')
            ->action(function (Order $record, array $data, CourierManager $couriers): void {
                $available = $couriers->available();
                if (! isset($available[$data['courier']])) {
                    Notification::make()->danger()
                        ->title(ucfirst($data['courier']).' is not configured yet')
                        ->body('Go to Setup, Courier & SEO -> Courier API and save your '.ucfirst($data['courier']).' credentials first.')
                        ->persistent()
                        ->send();

                    return;
                }

                try {
                    $result = $couriers->send($record, $data['courier'], [
                        'city_id' => $data['city_id'] ?? null,
                        'zone_id' => $data['zone_id'] ?? null,
                        'delivery_type' => $data['delivery_type'] ?? null,
                        'weight' => $data['weight'] ?? null,
                    ]);
                } catch (CourierException|\Throwable $e) {
                    Notification::make()->danger()
                        ->title('Could not create the consignment')
                        ->body($e->getMessage())
                        ->persistent()
                        ->send();

                    return;
                }

                Notification::make()->success()
                    ->title('Consignment created')
                    ->body('Tracking: '.($result->trackingCode ?? $result->consignmentId))
                    ->send();
            });
    }

    /**
     * @param  array<string, mixed>  $report
     */
    public static function renderFraudReportHtml(array $report): HtmlString
    {
        $summary = $report['summary'] ?? [];
        $store = $report['store'] ?? [];
        $sf = $report['steadfast'] ?? [];
        $pt = $report['pathao'] ?? [];

        $rateText = $summary['success_rate'] !== null ? $summary['success_rate'] . '%' : 'N/A';
        $riskColor = e((string) ($summary['risk_color'] ?? '#64748b'));
        $riskLabel = e((string) ($summary['risk_label'] ?? 'Unknown'));

        $sfNote = !($sf['configured'] ?? false)
            ? '<span style="color:#94a3b8;font-size:11px;">(API key not set)</span>'
            : (!($sf['ok'] ?? false) ? '<span style="color:#f87171;font-size:11px;">(' . e((string) ($sf['message'] ?? 'Error')) . ')</span>' : '');

        $ptNote = !($pt['configured'] ?? false)
            ? '<span style="color:#94a3b8;font-size:11px;">(API key not set)</span>'
            : (!($pt['ok'] ?? false) ? '<span style="color:#f87171;font-size:11px;">(' . e((string) ($pt['message'] ?? 'Error')) . ')</span>' : '');

        $html = <<<HTML
        <div style="font-size:13px;line-height:1.5;">
            <div style="padding:12px 16px;border-radius:10px;background:{$riskColor}22;border:1px solid {$riskColor};margin-bottom:14px;display:flex;justify-content:space-between;align-items:center;">
                <div>
                    <div style="font-size:11px;opacity:0.8;text-transform:uppercase;letter-spacing:0.05em;">Overall Assessment</div>
                    <div style="font-weight:700;font-size:15px;color:{$riskColor};">{$riskLabel}</div>
                </div>
                <div style="text-align:right;">
                    <div style="font-size:11px;opacity:0.8;">Delivery Success Rate</div>
                    <div style="font-weight:800;font-size:20px;">{$rateText}</div>
                </div>
            </div>

            <table style="width:100%;border-collapse:collapse;font-size:13px;">
                <thead>
                    <tr style="border-bottom:1px solid rgba(148,163,184,0.25);text-align:left;">
                        <th style="padding:8px 6px;">Source</th>
                        <th style="padding:8px 6px;text-align:center;">Total</th>
                        <th style="padding:8px 6px;text-align:center;color:#22c55e;">Delivered</th>
                        <th style="padding:8px 6px;text-align:center;color:#ef4444;">Cancelled</th>
                    </tr>
                </thead>
                <tbody>
                    <tr style="border-bottom:1px solid rgba(148,163,184,0.15);">
                        <td style="padding:8px 6px;font-weight:600;">Store History (Classy Bazar)</td>
                        <td style="padding:8px 6px;text-align:center;">{$store['total']}</td>
                        <td style="padding:8px 6px;text-align:center;color:#22c55e;font-weight:600;">{$store['delivered']}</td>
                        <td style="padding:8px 6px;text-align:center;color:#ef4444;font-weight:600;">{$store['cancelled']}</td>
                    </tr>
                    <tr style="border-bottom:1px solid rgba(148,163,184,0.15);">
                        <td style="padding:8px 6px;font-weight:600;">Steadfast Courier {$sfNote}</td>
                        <td style="padding:8px 6px;text-align:center;">{$sf['total']}</td>
                        <td style="padding:8px 6px;text-align:center;color:#22c55e;font-weight:600;">{$sf['delivered']}</td>
                        <td style="padding:8px 6px;text-align:center;color:#ef4444;font-weight:600;">{$sf['cancelled']}</td>
                    </tr>
                    <tr style="border-bottom:1px solid rgba(148,163,184,0.15);">
                        <td style="padding:8px 6px;font-weight:600;">Pathao Courier {$ptNote}</td>
                        <td style="padding:8px 6px;text-align:center;">{$pt['total']}</td>
                        <td style="padding:8px 6px;text-align:center;color:#22c55e;font-weight:600;">{$pt['delivered']}</td>
                        <td style="padding:8px 6px;text-align:center;color:#ef4444;font-weight:600;">{$pt['cancelled']}</td>
                    </tr>
                    <tr style="font-weight:700;">
                        <td style="padding:10px 6px;">Combined Total</td>
                        <td style="padding:10px 6px;text-align:center;">{$summary['total']}</td>
                        <td style="padding:10px 6px;text-align:center;color:#22c55e;">{$summary['delivered']}</td>
                        <td style="padding:10px 6px;text-align:center;color:#ef4444;">{$summary['cancelled']}</td>
                    </tr>
                </tbody>
            </table>
        </div>
        HTML;

        return new HtmlString($html);
    }
}
