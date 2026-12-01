<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Models\Order;
use App\Services\Couriers\CourierException;
use App\Services\Couriers\CourierManager;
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
                        if (! $item) {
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
                    ->description(fn ($record) => $record->phone),

                TextColumn::make('items_count')
                    ->label('Items')
                    ->badge()
                    ->color('gray')
                    ->counts('items'),

                TextColumn::make('total')
                    ->weight('bold')
                    ->color('success')
                    ->sortable()
                    ->formatStateUsing(fn ($state) => Money::format((int) $state)),

                TextColumn::make('shipping_area')
                    ->label('Area')
                    ->badge()
                    ->color(fn ($state) => $state === 'inside' ? 'info' : 'warning')
                    ->formatStateUsing(fn ($state) => $state === 'inside' ? 'Inside Dhaka' : 'Outside Dhaka')
                    ->toggleable(),

                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn ($state) => Order::STATUS_LABELS[$state] ?? $state)
                    ->color(fn (string $state) => match ($state) {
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
                    ->formatStateUsing(fn ($state) => strtoupper((string) $state))
                    ->description(fn (Order $record) => $record->transaction_id ? "Trx: {$record->transaction_id}" : ($record->payment_number ? "From: {$record->payment_number}" : null))
                    ->toggleable(),

                TextColumn::make('courier')
                    ->badge()
                    ->placeholder('Not sent')
                    ->description(fn ($record) => $record->courier_consignment_id)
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
                    ->query(fn ($query) => $query->whereHas('items', fn ($items) => $items->where('pricing_type', 'wholesale'))),
            ])
            ->recordActions([
                ViewAction::make(),

                Action::make('downloadPdf')
                    ->label('Invoice PDF')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('info')
                    ->url(fn (Order $record): string => route('admin.orders.invoice-pdf', ['order' => $record])),

                Action::make('sendToCourier')
                    ->label('Send to courier')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('success')
                    ->visible(fn (Order $record) => blank($record->courier_consignment_id)
                        && ! in_array($record->status, ['cancelled', 'returned', 'delivered'], true)
                        && count(app(CourierManager::class)->available()) > 0)
                    ->schema([
                        Select::make('courier')
                            ->label('Courier')
                            ->options(fn () => app(CourierManager::class)->available())
                            ->required(),
                    ])
                    ->requiresConfirmation()
                    ->modalDescription('A consignment will be created and the order marked as in transit.')
                    ->action(function (Order $record, array $data, CourierManager $couriers) {
                        try {
                            $result = $couriers->send($record, $data['courier']);
                        } catch (CourierException $e) {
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
                    }),

                Action::make('updateStatus')
                    ->label('Update status')
                    ->icon('heroicon-o-truck')
                    ->color('primary')
                    ->schema([
                        Select::make('status')
                            ->label('New status')
                            ->options(Order::STATUS_LABELS)
                            ->required()
                            ->default(fn ($record) => $record->status),

                        TextInput::make('carrier')
                            ->label('Courier')
                            ->placeholder('Steadfast / Pathao / RedX')
                            ->default(fn ($record) => $record->carrier),

                        TextInput::make('tracking_code')
                            ->label('Consignment ID')
                            ->default(fn ($record) => $record->tracking_code),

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
                            Notification::make()->success()->title(count($ids).' order(s) deleted')->send();
                        }
                    })
                    ->deselectRecordsAfterCompletion(),

                BulkActionGroup::make([
                    BulkAction::make('bulkDownloadInvoices')
                        ->label('Download Invoices (PDF)')
                        ->icon('heroicon-o-arrow-down-tray')
                        ->color('info')
                        ->action(function (Collection $records, OrderInvoicePdfService $pdf) {
                            $records->loadMissing(['items']);
                            $binary = $pdf->renderMultiPdf($records);
                            $filename = 'Invoices-'.now()->format('Ymd-His').'-('.$records->count().').pdf';

                            return response()->streamDownload(function () use ($binary): void {
                                echo $binary;
                            }, $filename, [
                                'Content-Type' => 'application/pdf',
                            ]);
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
                                ->required(),
                        ])
                        ->requiresConfirmation()
                        ->modalHeading('Send selected orders to courier')
                        ->modalDescription('All eligible orders will be pushed to the chosen courier and marked as In Transit. Orders already sent or cancelled/delivered will be skipped.')
                        ->action(function (Collection $records, array $data, CourierManager $couriers): void {
                            $available = $couriers->available();
                            if (! isset($available[$data['courier']])) {
                                Notification::make()->danger()
                                    ->title('Courier not configured')
                                    ->body('Please enable and enter API credentials for '.ucfirst($data['courier']).' in Settings -> Integrations first.')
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
                                    $couriers->send($order, $data['courier']);
                                    $sent++;
                                } catch (CourierException $e) {
                                    $errors[] = "{$order->order_number}: {$e->getMessage()}";
                                } catch (\Throwable $e) {
                                    $errors[] = "{$order->order_number}: {$e->getMessage()}";
                                }
                            }

                            if ($sent > 0) {
                                Notification::make()->success()
                                    ->title("{$sent} order(s) sent to ".ucfirst($data['courier']))
                                    ->body($skipped > 0 ? "{$skipped} already sent or ineligible order(s) were skipped." : null)
                                    ->send();
                            }

                            if (count($errors) > 0) {
                                Notification::make()->danger()
                                    ->title(count($errors).' order(s) failed to send')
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
                                ->title($records->count().' order(s) updated to '.(Order::STATUS_LABELS[$data['status']] ?? $data['status']))
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),

                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
