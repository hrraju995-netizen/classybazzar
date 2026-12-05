<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Filament\Pages\ManageSettings;
use App\Filament\Resources\Pages\PageResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPages extends ListRecords
{
    protected static string $resource = PageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('editAboutUs')
                ->label('Edit About Us Page')
                ->icon('heroicon-o-information-circle')
                ->color('info')
                ->url(fn (): string => ManageSettings::getUrl(['section' => 'about-page'])),
            CreateAction::make(),
        ];
    }
}
