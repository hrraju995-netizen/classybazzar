<?php

namespace App\Filament\Resources\Categories\Schemas;

use App\Models\Category;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class CategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Grid::make(['default' => 1, 'xl' => 3])
                    ->schema([
                        Group::make([
                            Section::make('Category details')
                                ->description('Basic information, parent category (for subcategories), and URL slug.')
                                ->icon('heroicon-o-squares-2x2')
                                ->columns(2)
                                ->schema([
                                    TextInput::make('name')
                                        ->label('Category name')
                                        ->placeholder('e.g. Home & Living')
                                        ->prefixIcon('heroicon-o-tag')
                                        ->required()
                                        ->maxLength(160)
                                        ->live(onBlur: true)
                                        ->afterStateUpdated(function ($state, $get, $set): void {
                                            if (blank($get('slug')) && filled($state)) {
                                                $set('slug', Str::slug((string) $state));
                                            }
                                        }),

                                    TextInput::make('slug')
                                        ->label('URL Slug')
                                        ->placeholder('Auto-generated if left blank')
                                        ->prefixIcon('heroicon-o-link')
                                        ->maxLength(180)
                                        ->unique(ignoreRecord: true),

                                    Select::make('parent_id')
                                        ->label('Parent Category (optional — leave blank for Main Category)')
                                        ->relationship(
                                            name: 'parent',
                                            titleAttribute: 'name',
                                            modifyQueryUsing: fn (Builder $query, ?Category $record) => $query
                                                ->when($record?->exists, fn (Builder $q) => $q->whereKeyNot($record->id))
                                                ->orderBy('sort_order')
                                                ->orderBy('name'),
                                        )
                                        ->searchable()
                                        ->preload()
                                        ->native(false)
                                        ->placeholder('None (Top-level Parent Category)')
                                        ->helperText('Select a parent category to make this a subcategory / nested category.')
                                        ->columnSpanFull(),

                                    Textarea::make('description')
                                        ->label('Description')
                                        ->placeholder('Short summary shown on category pages...')
                                        ->rows(3)
                                        ->columnSpanFull(),
                                ]),

                            Section::make('Subcategories (Nested Categories)')
                                ->description('Quickly add, edit, upload icons (64 × 64 px), reorder, or remove subcategories directly inside this category.')
                                ->icon('heroicon-o-list-bullet')
                                ->schema([
                                    Repeater::make('children')
                                        ->relationship('children')
                                        ->hiddenLabel()
                                        ->defaultItems(0)
                                        ->reorderable()
                                        ->orderColumn('sort_order')
                                        ->collapsible()
                                        ->addActionLabel('Add Subcategory')
                                        ->itemLabel(fn (array $state): string => (string) ($state['name'] ?? 'New Subcategory'))
                                        ->columns(6)
                                        ->schema([
                                            FileUpload::make('image')
                                                ->label('Subcategory Icon (64×64 px)')
                                                ->image()
                                                ->disk('public')
                                                ->directory('categories')
                                                ->imagePreviewHeight('64')
                                                ->maxSize(2048)
                                                ->helperText('Size: 64 × 64 px (1:1 square, PNG/SVG/WebP, max 2 MB).')
                                                ->columnSpan(2),

                                            TextInput::make('name')
                                                ->label('Subcategory Name')
                                                ->placeholder('e.g. Kitchen & Dining')
                                                ->required()
                                                ->maxLength(160)
                                                ->live(onBlur: true)
                                                ->afterStateUpdated(function ($state, $get, $set): void {
                                                    if (blank($get('slug')) && filled($state)) {
                                                        $set('slug', Str::slug((string) $state));
                                                    }
                                                })
                                                ->columnSpan(2),

                                            TextInput::make('slug')
                                                ->label('URL Slug')
                                                ->placeholder('auto-generated')
                                                ->maxLength(180)
                                                ->columnSpan(1),

                                            Toggle::make('is_active')
                                                ->label('Active')
                                                ->default(true)
                                                ->inline(false)
                                                ->columnSpan(1),
                                        ]),
                                ]),
                        ])->columnSpan(['xl' => 2]),

                        Group::make([
                            Section::make('Category icon & display')
                                ->description('Upload category/subcategory icon and set display order on the storefront.')
                                ->icon('heroicon-o-photo')
                                ->schema([
                                    FileUpload::make('image')
                                        ->label('Category Icon / Thumbnail (64×64 px or 128×128 px)')
                                        ->image()
                                        ->disk('public')
                                        ->directory('categories')
                                        ->imagePreviewHeight('140')
                                        ->maxSize(2048)
                                        ->helperText('Recommended size: 64 × 64 px (Sidebar/Menu Icon) or 128 × 128 px (Homepage Card), 1:1 Square ratio. Formats: PNG (transparent recommended), SVG, WebP, JPG — Max 2 MB.'),

                                    TextInput::make('sort_order')
                                        ->label('Display order')
                                        ->prefixIcon('heroicon-o-arrows-up-down')
                                        ->required()
                                        ->numeric()
                                        ->default(0)
                                        ->helperText('Lower numbers appear first in menus.'),

                                    Toggle::make('is_active')
                                        ->label('Active on storefront')
                                        ->default(true)
                                        ->helperText('Hidden categories will not appear in navigation.'),
                                ]),
                        ])->columnSpan(['xl' => 1]),
                    ]),
            ]);
    }
}
