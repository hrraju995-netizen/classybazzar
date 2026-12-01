<?php

namespace App\Filament\Resources\Customers\Tables;

use App\Support\Money;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class CustomersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Customer')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->icon('heroicon-m-user-circle')
                    ->iconColor('primary')
                    ->description(fn ($record): string => $record->email ?: 'No email set'),

                TextColumn::make('phone')
                    ->label('Phone')
                    ->searchable()
                    ->copyable()
                    ->icon('heroicon-m-phone')
                    ->iconColor('gray')
                    ->placeholder('Not set'),

                TextColumn::make('address')
                    ->label('Address / City')
                    ->searchable()
                    ->limit(36)
                    ->description(fn ($record): ?string => $record->city)
                    ->placeholder('No address saved'),

                TextColumn::make('auth_provider')
                    ->label('Sign-in')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'google' => 'Google',
                        'phone' => 'Phone',
                        default => 'Email',
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'google' => 'info',
                        'phone' => 'success',
                        default => 'gray',
                    }),

                TextColumn::make('orders_count')
                    ->label('Orders')
                    ->badge()
                    ->color('primary')
                    ->sortable(),

                TextColumn::make('orders_sum_total')
                    ->label('Total spent')
                    ->weight('bold')
                    ->color('success')
                    ->sortable()
                    ->formatStateUsing(fn ($state): string => Money::format((int) ($state ?? 0))),

                TextColumn::make('created_at')
                    ->label('Joined')
                    ->dateTime('d M Y')
                    ->sortable()
                    ->color('gray'),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('auth_provider')
                    ->label('Sign-in method')
                    ->options([
                        'email' => 'Email',
                        'phone' => 'Phone Number',
                        'google' => 'Google Account',
                    ]),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkAction::make('deleteSelectedCustomers')
                    ->label('Delete Selected')
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->button()
                    ->requiresConfirmation()
                    ->modalHeading('Delete selected customers?')
                    ->modalDescription('Are you sure you want to delete all selected customer accounts?')
                    ->modalSubmitActionLabel('Yes, Delete All Selected')
                    ->action(function (Collection $records): void {
                        $ids = $records->where('is_admin', false)->pluck('id')->all();
                        if ($ids !== []) {
                            \App\Models\User::query()->whereIn('id', $ids)->delete();
                            \Filament\Notifications\Notification::make()->success()->title(count($ids).' customer(s) deleted')->send();
                        }
                    })
                    ->deselectRecordsAfterCompletion(),

                BulkActionGroup::make([
                    BulkAction::make('exportCsv')
                        ->label('Export CSV')
                        ->icon('heroicon-o-arrow-down-tray')
                        ->color('info')
                        ->action(function (Collection $records) {
                            $filename = 'customers-'.now()->format('Ymd-His').'.csv';

                            return response()->streamDownload(function () use ($records): void {
                                $out = fopen('php://output', 'w');
                                fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF)); // UTF-8 BOM for Bengali support in Excel
                                fputcsv($out, ['ID', 'Name', 'Phone', 'Email', 'Address', 'City', 'Sign-in', 'Joined']);
                                foreach ($records as $c) {
                                    fputcsv($out, [
                                        $c->id,
                                        $c->name,
                                        $c->phone,
                                        $c->email,
                                        $c->address,
                                        $c->city,
                                        $c->auth_provider ?? 'email',
                                        $c->created_at?->format('Y-m-d H:i'),
                                    ]);
                                }
                                fclose($out);
                            }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
                        })
                        ->deselectRecordsAfterCompletion(),

                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}

