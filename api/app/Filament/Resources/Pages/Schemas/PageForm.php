<?php

namespace App\Filament\Resources\Pages\Schemas;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class PageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Grid::make(['default' => 1, 'xl' => 3])
                    ->schema([
                        Group::make([
                            Section::make('Page content')
                                ->description('Create or edit informational pages such as About Us, Privacy Policy, FAQ, or Terms.')
                                ->icon('heroicon-o-document-text')
                                ->columns(2)
                                ->schema([
                                    TextInput::make('title')
                                        ->label('Page title')
                                        ->placeholder('e.g. Frequently Asked Questions')
                                        ->prefixIcon('heroicon-o-document')
                                        ->required()
                                        ->maxLength(200)
                                        ->live(onBlur: true)
                                        ->afterStateUpdated(function ($state, $get, $set): void {
                                            if (blank($get('slug')) && filled($state)) {
                                                $set('slug', Str::slug((string) $state));
                                            }
                                        }),

                                    TextInput::make('slug')
                                        ->label('URL Slug')
                                        ->placeholder('auto-generated-from-title')
                                        ->prefixIcon('heroicon-o-link')
                                        ->maxLength(220)
                                        ->live(onBlur: true)
                                        ->unique(ignoreRecord: true)
                                        ->helperText('Leave blank to build it from the title. The page will live at /<slug>.'),

                                    RichEditor::make('content')
                                        ->label('Intro / Body content (optional if using FAQ Accordion below)')
                                        ->columnSpanFull(),
                                ]),

                            Section::make('Interactive FAQ Accordion (Click Question to Expand Answer)')
                                ->description('Add Question & Answer pairs below. Visitors can click any question to smoothly open/close its answer on the storefront.')
                                ->icon('heroicon-o-question-mark-circle')
                                ->schema([
                                    Repeater::make('faqs')
                                        ->hiddenLabel()
                                        ->reorderable()
                                        ->collapsible()
                                        ->defaultItems(0)
                                        ->addActionLabel('Add FAQ Question & Answer')
                                        ->itemLabel(fn (array $state): string => (string) ($state['question'] ?? 'New Question'))
                                        ->schema([
                                            TextInput::make('question')
                                                ->label('Question')
                                                ->placeholder('e.g. How long does delivery take inside & outside Dhaka?')
                                                ->required()
                                                ->maxLength(300),

                                            Textarea::make('answer')
                                                ->label('Answer')
                                                ->placeholder('Write the detailed answer shown when the customer clicks this question...')
                                                ->rows(3)
                                                ->required(),
                                        ]),
                                ]),
                        ])->columnSpan(['xl' => 2]),

                        Group::make([
                            Section::make('Visibility & SEO')
                                ->description('Search engine metadata and publication status.')
                                ->icon('heroicon-o-globe-alt')
                                ->schema([
                                    Toggle::make('is_published')
                                        ->label('Published on storefront')
                                        ->default(true)
                                        ->helperText('Unpublished pages return 404 to visitors.'),

                                    TextInput::make('meta_title')
                                        ->label('SEO Meta Title')
                                        ->prefixIcon('heroicon-o-magnifying-glass')
                                        ->maxLength(200)
                                        ->helperText('Falls back to the page title when blank.'),

                                    Textarea::make('meta_description')
                                        ->label('SEO Meta Description')
                                        ->rows(4)
                                        ->maxLength(500)
                                        ->placeholder('Brief summary for search results...'),
                                ]),
                        ])->columnSpan(['xl' => 1]),
                    ]),
            ]);
    }
}
