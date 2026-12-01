<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Models\Category;
use App\Models\Product;
use App\Support\Money;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Grid::make(['default' => 1, 'xl' => 3])
                    ->gap(true)
                    ->schema([
                        // ---------------- Main column ----------------
                        Group::make([
                            Section::make('Product details')
                                ->description('Name, category and description shown on the product page.')
                                ->icon('heroicon-o-cube')
                                ->columns(2)
                                ->schema([
                                    TextInput::make('title')
                                        ->label('Product name')
                                        ->placeholder('e.g. Premium Cotton T-Shirt')
                                        ->prefixIcon('heroicon-o-tag')
                                        ->required()
                                        ->maxLength(200)
                                        ->columnSpanFull(),

                                    Select::make('product_type')
                                        ->label('Product type')
                                        ->options([
                                            'simple' => 'Simple product',
                                            'variable' => 'Variable product',
                                        ])
                                        ->default('simple')
                                        ->required()
                                        ->live()
                                        ->native(false)
                                        ->prefixIcon('heroicon-o-squares-2x2')
                                        ->helperText('Variable products can have separate options, prices, stock and images.'),

                                    Select::make('parent_category_id')
                                        ->label('Category (Parent Category)')
                                        ->options(fn () => Category::query()
                                            ->whereNull('parent_id')
                                            ->orderBy('sort_order')
                                            ->orderBy('name')
                                            ->pluck('name', 'id')
                                            ->all())
                                        ->searchable()
                                        ->preload()
                                        ->native(false)
                                        ->live()
                                        ->dehydrated(false)
                                        ->prefixIcon('heroicon-o-folder')
                                        ->placeholder('Choose a parent category')
                                        ->required()
                                        ->afterStateHydrated(function (Select $component, ?Product $record): void {
                                            if (! $record || ! $record->category_id) {
                                                return;
                                            }
                                            $cat = Category::with('parent.parent')->find($record->category_id);
                                            if (! $cat) {
                                                return;
                                            }
                                            if ($cat->parent && $cat->parent->parent) {
                                                $component->state($cat->parent->parent->id);
                                            } elseif ($cat->parent) {
                                                $component->state($cat->parent->id);
                                            } else {
                                                $component->state($cat->id);
                                            }
                                        })
                                        ->afterStateUpdated(function ($state, $set): void {
                                            $set('subcategory_id', null);
                                            $set('child_subcategory_id', null);
                                            $set('category_id', $state ? (int) $state : null);
                                        }),

                                    Select::make('subcategory_id')
                                        ->label('Subcategory (Optional)')
                                        ->options(function ($get): array {
                                            $parentId = (int) ($get('parent_category_id') ?? 0);
                                            if ($parentId <= 0) {
                                                return [];
                                            }

                                            return Category::query()
                                                ->where('parent_id', $parentId)
                                                ->orderBy('sort_order')
                                                ->orderBy('name')
                                                ->pluck('name', 'id')
                                                ->all();
                                        })
                                        ->searchable()
                                        ->preload()
                                        ->native(false)
                                        ->live()
                                        ->dehydrated(false)
                                        ->prefixIcon('heroicon-o-folder-open')
                                        ->placeholder('Keep in Parent Category (or choose Subcategory)')
                                        ->helperText('Select a subcategory, or leave blank to upload directly into the Parent Category.')
                                        ->visible(function ($get): bool {
                                            $parentId = (int) ($get('parent_category_id') ?? 0);

                                            return $parentId > 0 && Category::query()->where('parent_id', $parentId)->exists();
                                        })
                                        ->afterStateHydrated(function (Select $component, ?Product $record): void {
                                            if (! $record || ! $record->category_id) {
                                                return;
                                            }
                                            $cat = Category::with('parent.parent')->find($record->category_id);
                                            if (! $cat || ! $cat->parent) {
                                                return;
                                            }
                                            if ($cat->parent->parent) {
                                                $component->state($cat->parent->id);
                                            } else {
                                                $component->state($cat->id);
                                            }
                                        })
                                        ->afterStateUpdated(function ($state, $get, $set): void {
                                            $set('child_subcategory_id', null);
                                            $set('category_id', filled($state) ? (int) $state : ((int) $get('parent_category_id') ?: null));
                                        }),

                                    Select::make('child_subcategory_id')
                                        ->label('Nested Subcategory (Optional)')
                                        ->options(function ($get): array {
                                            $subId = (int) ($get('subcategory_id') ?? 0);
                                            if ($subId <= 0) {
                                                return [];
                                            }

                                            return Category::query()
                                                ->where('parent_id', $subId)
                                                ->orderBy('sort_order')
                                                ->orderBy('name')
                                                ->pluck('name', 'id')
                                                ->all();
                                        })
                                        ->searchable()
                                        ->preload()
                                        ->native(false)
                                        ->live()
                                        ->dehydrated(false)
                                        ->prefixIcon('heroicon-o-chevron-double-right')
                                        ->placeholder('Keep in Subcategory (or choose Nested Subcategory)')
                                        ->visible(function ($get): bool {
                                            $subId = (int) ($get('subcategory_id') ?? 0);

                                            return $subId > 0 && Category::query()->where('parent_id', $subId)->exists();
                                        })
                                        ->afterStateHydrated(function (Select $component, ?Product $record): void {
                                            if (! $record || ! $record->category_id) {
                                                return;
                                            }
                                            $cat = Category::with('parent.parent')->find($record->category_id);
                                            if ($cat && $cat->parent && $cat->parent->parent) {
                                                $component->state($cat->id);
                                            }
                                        })
                                        ->afterStateUpdated(function ($state, $get, $set): void {
                                            $set('category_id', filled($state) ? (int) $state : ((int) ($get('subcategory_id') ?: $get('parent_category_id')) ?: null));
                                        }),

                                    Hidden::make('category_id')
                                        ->required()
                                        ->dehydrateStateUsing(function ($state, $get): ?int {
                                            $resolved = $get('child_subcategory_id')
                                                ?: $get('subcategory_id')
                                                ?: $get('parent_category_id')
                                                ?: $state;

                                            return filled($resolved) ? (int) $resolved : null;
                                        }),

                                    TextInput::make('brand')
                                        ->placeholder('e.g. Nike')
                                        ->prefixIcon('heroicon-o-building-storefront')
                                        ->maxLength(120),

                                    TextInput::make('sku')
                                        ->label('SKU')
                                        ->placeholder('e.g. TSH-001')
                                        ->prefixIcon('heroicon-o-qr-code')
                                        ->maxLength(80)
                                        ->unique(ignoreRecord: true)
                                        ->visible(fn ($get) => $get('product_type') !== 'variable'),

                                    TextInput::make('slug')
                                        ->placeholder('auto-generated-from-name')
                                        ->prefixIcon('heroicon-o-link')
                                        ->helperText('Leave blank to use the product name. Duplicate names receive -2, -3, etc.')
                                        ->maxLength(220)
                                        ->columnSpanFull(),

                                    Textarea::make('description')
                                        ->placeholder('Describe the product: material, size, features...')
                                        ->rows(5)
                                        ->columnSpanFull(),
                                ]),

                            Section::make('Pricing & stock')
                                ->description('Enter Regular Price and optional Discount Price in Taka. Discount % is calculated automatically.')
                                ->icon('heroicon-o-banknotes')
                                ->columns(4)
                                ->visible(fn ($get) => $get('product_type') !== 'variable')
                                ->schema([
                                    TextInput::make('price')
                                        ->label('Regular Price')
                                        ->prefix('৳')
                                        ->placeholder('0.00')
                                        ->numeric()
                                        ->minValue(0)
                                        ->default(0)
                                        ->live(onBlur: true)
                                        ->required(fn ($get) => $get('product_type') !== 'variable')
                                        ->formatStateUsing(fn ($state) => $state === null ? null : Money::toTaka((int) $state))
                                        ->afterStateUpdated(function ($state, $get, $set): void {
                                            $reg = (float) ($state ?? 0);
                                            $discPrice = $get('discount_price');
                                            if ($reg > 0 && filled($discPrice) && (float) $discPrice > 0 && (float) $discPrice < $reg) {
                                                $pct = round((($reg - (float) $discPrice) / $reg) * 100, 2);
                                                $set('discount_percentage', max(0, min(99, $pct)));
                                            }
                                        })
                                        ->dehydrateStateUsing(fn ($state) => blank($state) ? null : Money::toPoisha($state)),

                                    TextInput::make('discount_price')
                                        ->label('Discount Price')
                                        ->prefix('৳')
                                        ->placeholder('Optional sale price')
                                        ->numeric()
                                        ->minValue(0)
                                        ->live(onBlur: true)
                                        ->dehydrated(false)
                                        ->afterStateHydrated(function (TextInput $component, $get, $record): void {
                                            if (! $record) {
                                                return;
                                            }
                                            $reg = Money::toTaka((int) ($record->price ?? 0));
                                            $pct = (float) ($record->discount_percentage ?? 0);
                                            if ($reg > 0 && $pct > 0) {
                                                $component->state(round($reg * (1 - $pct / 100), 2));
                                            }
                                        })
                                        ->afterStateUpdated(function ($state, $get, $set): void {
                                            $reg = (float) ($get('price') ?? 0);
                                            $disc = (float) ($state ?? 0);
                                            if ($reg > 0 && filled($state) && $disc > 0 && $disc < $reg) {
                                                $pct = round((($reg - $disc) / $reg) * 100, 2);
                                                $set('discount_percentage', max(0, min(99, $pct)));
                                            } elseif (blank($state) || $disc <= 0 || $disc >= $reg) {
                                                $set('discount_percentage', 0);
                                            }
                                        }),

                                    TextInput::make('discount_percentage')
                                        ->label('Discount % (Auto)')
                                        ->suffix('%')
                                        ->numeric()
                                        ->minValue(0)
                                        ->maxValue(99)
                                        ->default(0)
                                        ->live(onBlur: true)
                                        ->afterStateUpdated(function ($state, $get, $set): void {
                                            $reg = (float) ($get('price') ?? 0);
                                            $pct = (float) ($state ?? 0);
                                            if ($reg > 0 && $pct > 0 && $pct < 100) {
                                                $set('discount_price', round($reg * (1 - $pct / 100), 2));
                                            } elseif ($pct <= 0) {
                                                $set('discount_price', null);
                                            }
                                        }),

                                    TextInput::make('stock')
                                        ->label('Stock quantity')
                                        ->suffixIcon('heroicon-o-archive-box')
                                        ->numeric()
                                        ->minValue(0)
                                        ->default(0)
                                        ->required(fn ($get) => $get('product_type') !== 'variable'),
                                ]),

                            Section::make('Variation options')
                                ->description('Define option names and all values once. Example: Color = Red, Blue and Size = M, L.')
                                ->icon('heroicon-o-adjustments-horizontal')
                                ->visible(fn ($get) => $get('product_type') === 'variable')
                                ->schema([
                                    Repeater::make('variation_options')
                                        ->hiddenLabel()
                                        ->columns(2)
                                        ->minItems(1)
                                        ->defaultItems(1)
                                        ->required()
                                        ->reorderable()
                                        ->addActionLabel('Add another option')
                                        ->itemLabel(fn (array $state) => $state['name'] ?? 'New option')
                                        ->live()
                                        ->afterStateUpdated(function ($state, $get, $set): void {
                                            $set('variants', self::syncVariantOptionRows(
                                                (array) ($get('variants') ?? []),
                                                (array) ($state ?? []),
                                            ));
                                        })
                                        ->schema([
                                            TextInput::make('name')
                                                ->label('Option name')
                                                ->placeholder('Color')
                                                ->required()
                                                ->live(onBlur: true),

                                            TagsInput::make('values')
                                                ->label('Available values')
                                                ->placeholder('Type a value and press Enter')
                                                ->required()
                                                ->live(),
                                        ]),
                                ]),

                            Section::make('Variations')
                                ->description('Add a sellable combination, choose its option values, then enter price and stock.')
                                ->icon('heroicon-o-rectangle-stack')
                                ->visible(fn ($get) => $get('product_type') === 'variable')
                                ->schema([
                                    Repeater::make('variants')
                                        ->relationship()
                                        ->orderColumn('position')
                                        ->reorderable()
                                        ->collapsible()
                                        ->cloneable()
                                        ->minItems(1)
                                        ->required()
                                        ->addActionLabel('Add variation')
                                        ->itemLabel(function (array $state) {
                                            if (filled($state['name'] ?? null)) {
                                                return $state['name'];
                                            }

                                            return implode(' / ', array_values(self::rowsToAttributes($state['attributes'] ?? []))) ?: 'New variation';
                                        })
                                        ->columns(6)
                                        ->schema([
                                            TextInput::make('name')
                                                ->label('Name (optional)')
                                                ->placeholder('Auto-generated from selected options')
                                                ->maxLength(160)
                                                ->columnSpan(3),

                                            TextInput::make('sku')
                                                ->label('Variation SKU')
                                                ->maxLength(80)
                                                ->unique(ignoreRecord: true)
                                                ->columnSpan(3),

                                            Repeater::make('attributes')
                                                ->label('Options')
                                                ->default(fn ($get) => self::attributeRows([], (array) $get('../../variation_options')))
                                                ->formatStateUsing(fn ($state, $get) => self::attributeRows(
                                                    (array) ($state ?? []),
                                                    (array) $get('../../variation_options'),
                                                ))
                                                ->dehydrateStateUsing(fn ($state, $get) => self::rowsToAttributes(
                                                    (array) ($state ?? []),
                                                    (array) $get('../../variation_options'),
                                                ))
                                                ->addable(false)
                                                ->deletable(false)
                                                ->reorderable(false)
                                                ->columns(2)
                                                ->itemLabel(fn (array $state) => $state['name'] ?? 'Option')
                                                ->schema([
                                                    TextInput::make('name')
                                                        ->label('Option')
                                                        ->readOnly(),

                                                    Select::make('value')
                                                        ->label('Choose value')
                                                        ->options(fn ($get) => self::valuesForOption(
                                                            (string) $get('name'),
                                                            (array) $get('../../../../variation_options'),
                                                        ))
                                                        ->native(false)
                                                        ->required(),
                                                ])
                                                ->required()
                                                ->columnSpanFull(),

                                            TextInput::make('price')
                                                ->label('Regular Price')
                                                ->prefix('৳')
                                                ->numeric()
                                                ->minValue(0)
                                                ->required()
                                                ->live(onBlur: true)
                                                ->formatStateUsing(fn ($state) => $state === null ? null : Money::toTaka((int) $state))
                                                ->afterStateUpdated(function ($state, $get, $set): void {
                                                    $reg = (float) ($state ?? 0);
                                                    $disc = $get('variant_discount_price');
                                                    if ($reg > 0 && filled($disc) && (float) $disc > 0 && (float) $disc < $reg) {
                                                        $set('discount_percentage', max(0, min(99, round((($reg - (float) $disc) / $reg) * 100, 2))));
                                                    }
                                                })
                                                ->dehydrateStateUsing(fn ($state) => blank($state) ? null : Money::toPoisha($state))
                                                ->columnSpan(2),

                                            TextInput::make('variant_discount_price')
                                                ->label('Discount Price')
                                                ->prefix('৳')
                                                ->placeholder('Optional')
                                                ->numeric()
                                                ->minValue(0)
                                                ->live(onBlur: true)
                                                ->dehydrated(false)
                                                ->afterStateHydrated(function (TextInput $component, $get): void {
                                                    $reg = (float) ($get('price') ?? 0);
                                                    $pct = (float) ($get('discount_percentage') ?? 0);
                                                    if ($reg > 0 && $pct > 0) {
                                                        $component->state(round($reg * (1 - $pct / 100), 2));
                                                    }
                                                })
                                                ->afterStateUpdated(function ($state, $get, $set): void {
                                                    $reg = (float) ($get('price') ?? 0);
                                                    $disc = (float) ($state ?? 0);
                                                    if ($reg > 0 && filled($state) && $disc > 0 && $disc < $reg) {
                                                        $set('discount_percentage', max(0, min(99, round((($reg - $disc) / $reg) * 100, 2))));
                                                    } elseif (blank($state) || $disc <= 0 || $disc >= $reg) {
                                                        $set('discount_percentage', 0);
                                                    }
                                                })
                                                ->columnSpan(2),

                                            TextInput::make('wholesale_price')
                                                ->label('Wholesale price')
                                                ->prefix('৳')
                                                ->numeric()
                                                ->minValue(0.01)
                                                ->required(fn ($get) => (bool) $get('../../is_wholesale'))
                                                ->visible(fn ($get) => (bool) $get('../../is_wholesale'))
                                                ->formatStateUsing(fn ($state) => $state === null ? null : Money::toTaka((int) $state))
                                                ->dehydrateStateUsing(fn ($state) => blank($state) ? null : Money::toPoisha($state))
                                                ->columnSpan(2),

                                            TextInput::make('discount_percentage')
                                                ->label('Discount %')
                                                ->suffix('%')
                                                ->numeric()
                                                ->minValue(0)
                                                ->maxValue(99)
                                                ->default(0)
                                                ->live(onBlur: true)
                                                ->afterStateUpdated(function ($state, $get, $set): void {
                                                    $reg = (float) ($get('price') ?? 0);
                                                    $pct = (float) ($state ?? 0);
                                                    if ($reg > 0 && $pct > 0 && $pct < 100) {
                                                        $set('variant_discount_price', round($reg * (1 - $pct / 100), 2));
                                                    } elseif ($pct <= 0) {
                                                        $set('variant_discount_price', null);
                                                    }
                                                })
                                                ->columnSpan(1),

                                            TextInput::make('stock')
                                                ->numeric()
                                                ->minValue(0)
                                                ->default(0)
                                                ->required()
                                                ->columnSpan(1),

                                            FileUpload::make('image')
                                                ->label('Variation image')
                                                ->image()
                                                ->imagePreviewHeight('120')
                                                ->disk('public')
                                                ->directory('products/variants')
                                                ->maxSize(4096)
                                                ->columnSpan(4),

                                            Toggle::make('is_active')
                                                ->label('Available for sale')
                                                ->default(true)
                                                ->columnSpan(2),
                                        ]),
                                ]),

                            Section::make('Images')
                                ->description('Main image is the product thumbnail. Gallery images appear on the product page.')
                                ->icon('heroicon-o-photo')
                                ->columns(2)
                                ->schema([
                                    FileUpload::make('thumbnail')
                                        ->label('Main image')
                                        ->image()
                                        ->imagePreviewHeight('180')
                                        ->disk('public')
                                        ->directory('products')
                                        ->maxSize(4096)
                                        ->helperText('JPG, PNG or WebP up to 4 MB.'),

                                    FileUpload::make('images')
                                        ->label('Gallery')
                                        ->image()
                                        ->multiple()
                                        ->reorderable()
                                        ->disk('public')
                                        ->directory('products')
                                        ->maxFiles(12)
                                        ->maxSize(4096)
                                        ->helperText('Up to 12 images. Drag to reorder; the first shows first.'),
                                ]),
                        ])->columnSpan(['xl' => 2]),

                        // ---------------- Side column ----------------
                        Group::make([
                            Section::make('Visibility')
                                ->description('Control where this product appears.')
                                ->icon('heroicon-o-eye')
                                ->schema([
                                    Toggle::make('is_active')
                                        ->label('Published')
                                        ->default(true)
                                        ->helperText('Unpublished products disappear from the storefront but stay on past orders.'),

                                    Toggle::make('is_featured')
                                        ->label('Featured (Explore Our Products)')
                                        ->helperText('Shows in the "Explore Our Products" section.'),

                                    Toggle::make('is_best_selling')
                                        ->label('Best Selling Product')
                                        ->helperText('Pin this product inside the "Best Selling Products" section on the homepage.'),

                                    Toggle::make('is_featured_promo')
                                        ->label('Featured Promotion Banner')
                                        ->helperText('Highlight this product in the large dark "Featured Offer" banner on the homepage.')
                                        ->live(),

                                    DateTimePicker::make('featured_promo_ends_at')
                                        ->label('Featured Promotion Date & Time (Optional)')
                                        ->native(false)
                                        ->visible(fn ($get) => (bool) $get('is_featured_promo'))
                                        ->helperText('Optional: Set end date & time to show countdown timer. Leave blank to hide the timer completely.'),

                                    Toggle::make('is_flash_sale')
                                        ->label('Flash sale')
                                        ->live(),

                                    DateTimePicker::make('flash_sale_ends_at')
                                        ->label('Flash sale ends')
                                        ->native(false)
                                        ->visible(fn ($get) => (bool) $get('is_flash_sale'))
                                        ->helperText('Leave blank to run until you turn it off.'),
                                ]),

                            Section::make('Wholesale pricing')
                                ->description('A lower unit price that activates when the customer reaches the minimum quantity.')
                                ->icon('heroicon-o-currency-bangladeshi')
                                ->schema([
                                    Toggle::make('is_wholesale')
                                        ->label('Available for wholesale')
                                        ->default(false)
                                        ->live(),

                                    TextInput::make('wholesale_min_quantity')
                                        ->label('Minimum quantity')
                                        ->numeric()
                                        ->minValue(2)
                                        ->maxValue(10000)
                                        ->default(10)
                                        ->required(fn ($get) => (bool) $get('is_wholesale'))
                                        ->visible(fn ($get) => (bool) $get('is_wholesale')),

                                    TextInput::make('wholesale_price')
                                        ->label('Wholesale unit price')
                                        ->prefix('৳')
                                        ->numeric()
                                        ->minValue(0.01)
                                        ->required(fn ($get) => (bool) $get('is_wholesale') && $get('product_type') !== 'variable')
                                        ->visible(fn ($get) => (bool) $get('is_wholesale') && $get('product_type') !== 'variable')
                                        ->formatStateUsing(fn ($state) => $state === null ? null : Money::toTaka((int) $state))
                                        ->dehydrateStateUsing(fn ($state) => blank($state) ? null : Money::toPoisha($state)),
                                ]),
                        ])->columnSpan(['xl' => 1]),
                    ]),
            ]);
    }

    /**
     * @param array<mixed> $state
     * @param array<int, array{name?: mixed, values?: mixed}> $options
     */
    public static function attributeRows(array $state, array $options): array
    {
        $attributes = self::rowsToAttributes($state);
        $rows = [];

        foreach ($options as $option) {
            $name = trim((string) ($option['name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $value = collect($attributes)->first(
                fn ($value, $existingName) => mb_strtolower(trim((string) $existingName)) === mb_strtolower($name),
            );
            $rows[] = ['name' => $name, 'value' => filled($value) ? $value : null];
        }

        if ($rows === [] && ! array_is_list($state)) {
            foreach ($state as $name => $value) {
                $rows[] = ['name' => $name, 'value' => $value];
            }
        }

        return $rows;
    }

    /**
     * @param array<mixed> $rows
     * @param array<int, array{name?: mixed, values?: mixed}> $options
     */
    public static function rowsToAttributes(array $rows, array $options = []): array
    {
        $containsFormRows = collect($rows)->contains(
            fn ($row) => is_array($row) && (array_key_exists('name', $row) || array_key_exists('value', $row)),
        );

        if (! $containsFormRows) {
            return $rows;
        }

        $attributes = [];
        foreach (array_values($rows) as $index => $row) {
            if (! is_array($row)) {
                continue;
            }

            $name = trim((string) ($row['name'] ?? ($options[$index]['name'] ?? '')));
            $value = trim((string) ($row['value'] ?? ''));
            if ($name !== '' && $value !== '') {
                $attributes[$name] = $value;
            }
        }

        return $attributes;
    }

    /** @param array<int, array{name?: mixed, values?: mixed}> $options */
    public static function valuesForOption(string $name, array $options): array
    {
        $option = collect($options)->first(
            fn ($option) => mb_strtolower(trim((string) ($option['name'] ?? ''))) === mb_strtolower(trim($name)),
        );

        return collect((array) ($option['values'] ?? []))
            ->mapWithKeys(fn ($value) => [(string) $value => (string) $value])
            ->all();
    }

    /**
     * @param array<mixed> $variants
     * @param array<int, array{name?: mixed, values?: mixed}> $options
     */
    public static function syncVariantOptionRows(array $variants, array $options): array
    {
        foreach ($variants as &$variant) {
            if (is_array($variant)) {
                $variant['attributes'] = self::attributeRows((array) ($variant['attributes'] ?? []), $options);
            }
        }

        return $variants;
    }
}
