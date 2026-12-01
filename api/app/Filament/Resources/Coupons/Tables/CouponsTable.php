<?php

namespace App\Filament\Resources\Coupons\Tables;

use App\Models\Coupon;
use App\Support\Money;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class CouponsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label('Promo Code')
                    ->badge()
                    ->color('primary')
                    ->weight('bold')
                    ->copyable()
                    ->searchable(),

                TextColumn::make('type')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state === 'percent' ? 'Percentage' : 'Fixed')
                    ->color(fn ($state) => $state === 'percent' ? 'info' : 'success'),

                TextColumn::make('value')
                    ->label('Discount')
                    ->weight('bold')
                    ->formatStateUsing(fn ($state, $record) => $record->type === 'percent'
                        ? rtrim(rtrim(number_format((float) $state, 2), '0'), '.').'%'
                        : '৳'.number_format((float) $state, 2))
                    ->sortable(),

                TextColumn::make('min_order_amount')
                    ->label('Min Spend')
                    ->formatStateUsing(fn ($state) => Money::format((int) $state))
                    ->sortable(),

                TextColumn::make('used_count')
                    ->label('Usage')
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn ($state, $record) => $record->usage_limit
                        ? "{$state} / {$record->usage_limit}"
                        : "{$state} / ∞")
                    ->sortable(),

                TextColumn::make('expires_at')
                    ->label('Expires')
                    ->dateTime('d M Y')
                    ->placeholder('Never')
                    ->sortable(),

                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkAction::make('deleteSelectedCoupons')
                    ->label('Delete Selected')
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->button()
                    ->requiresConfirmation()
                    ->modalHeading('Delete selected coupons?')
                    ->modalDescription('Are you sure you want to permanently delete all selected promo codes?')
                    ->modalSubmitActionLabel('Yes, Delete All Selected')
                    ->action(function (Collection $records): void {
                        $ids = $records->pluck('id')->all();
                        if ($ids !== []) {
                            Coupon::query()->whereIn('id', $ids)->delete();
                            Notification::make()
                                ->success()
                                ->title(count($ids).' coupon(s) deleted successfully')
                                ->send();
                        }
                    })
                    ->deselectRecordsAfterCompletion(),

                BulkActionGroup::make([
                    BulkAction::make('activateCoupons')
                        ->label('Activate')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->action(fn (Collection $records) => $records->each->update(['is_active' => true]))
                        ->deselectRecordsAfterCompletion(),

                    BulkAction::make('deactivateCoupons')
                        ->label('Deactivate')
                        ->icon('heroicon-o-x-circle')
                        ->color('warning')
                        ->action(fn (Collection $records) => $records->each->update(['is_active' => false]))
                        ->deselectRecordsAfterCompletion(),
                ]),
            ]);
    }
}
