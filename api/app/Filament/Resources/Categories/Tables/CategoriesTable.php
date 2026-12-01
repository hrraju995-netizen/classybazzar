<?php

namespace App\Filament\Resources\Categories\Tables;

use App\Models\Category;
use App\Services\StorefrontCache;
use App\Support\Media;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class CategoriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('image')
                    ->label('')
                    ->state(fn ($record) => Media::url($record->image))
                    ->square()
                    ->size(44)
                    ->extraImgAttributes(['class' => 'rounded-lg object-cover'])
                    ->defaultImageUrl(fn ($record) => 'https://ui-avatars.com/api/?name='.urlencode($record->name ?? 'C').'&color=fff&background=eb6e1b'),

                TextColumn::make('name')
                    ->label('Category')
                    ->weight('bold')
                    ->searchable()
                    ->sortable()
                    ->description(fn ($record) => $record->description ? str($record->description)->limit(50) : null),

                TextColumn::make('parent.name')
                    ->label('Parent')
                    ->badge()
                    ->color('warning')
                    ->placeholder('Main Category')
                    ->sortable(),

                TextColumn::make('children_count')
                    ->counts('children')
                    ->label('Subcategories')
                    ->badge()
                    ->color('primary')
                    ->sortable(),

                TextColumn::make('slug')
                    ->badge()
                    ->color('gray')
                    ->copyable()
                    ->searchable(),

                TextColumn::make('products_count')
                    ->counts('products')
                    ->label('Products')
                    ->badge()
                    ->color('info')
                    ->sortable(),

                TextColumn::make('sort_order')
                    ->label('Order')
                    ->numeric()
                    ->sortable(),

                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean(),

                TextColumn::make('updated_at')
                    ->label('Updated')
                    ->since()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('sort_order')
            ->filters([
                SelectFilter::make('parent_id')
                    ->label('Parent Category')
                    ->relationship('parent', 'name')
                    ->searchable()
                    ->preload(),

                TernaryFilter::make('is_active')
                    ->label('Active on Storefront'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkAction::make('deleteSelectedCategories')
                    ->label('Delete Selected')
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->button()
                    ->requiresConfirmation()
                    ->modalHeading('Delete selected categories?')
                    ->modalDescription('Are you sure you want to delete all selected categories? Any subcategories under them will be unlinked safely, and products inside deleted categories will also be removed.')
                    ->modalSubmitActionLabel('Yes, Delete All Selected')
                    ->action(function (Collection $records): void {
                        $ids = $records->pluck('id')->all();
                        if ($ids === []) {
                            return;
                        }

                        DB::transaction(function () use ($ids): void {
                            // Unlink self-referencing parent_id first so deleting parents + children together never hits FK issues
                            Category::query()->whereIn('parent_id', $ids)->update(['parent_id' => null]);
                            Category::query()->whereIn('id', $ids)->delete();
                        });

                        try {
                            app(StorefrontCache::class)->flush(['categories', 'products', 'settings', 'home']);
                        } catch (\Throwable) {
                        }

                        Notification::make()
                            ->success()
                            ->title(count($ids).' category(ies) deleted successfully')
                            ->send();
                    })
                    ->deselectRecordsAfterCompletion(),

                BulkActionGroup::make([
                    BulkAction::make('activate')
                        ->label('Mark Active')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->action(function (Collection $records): void {
                            $records->each->update(['is_active' => true]);
                            app(StorefrontCache::class)->flush(['categories', 'settings', 'home']);
                        })
                        ->deselectRecordsAfterCompletion(),

                    BulkAction::make('deactivate')
                        ->label('Hide from Storefront')
                        ->icon('heroicon-o-eye-slash')
                        ->color('warning')
                        ->action(function (Collection $records): void {
                            $records->each->update(['is_active' => false]);
                            app(StorefrontCache::class)->flush(['categories', 'settings', 'home']);
                        })
                        ->deselectRecordsAfterCompletion(),
                ]),
            ]);
    }
}
