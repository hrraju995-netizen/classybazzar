<?php

namespace App\Filament\Resources\Staff\Pages;

use App\Filament\Resources\Staff\StaffResource;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditStaff extends EditRecord
{
    protected static string $resource = StaffResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['is_admin'] = true;

        $role = (string) ($data['role'] ?? 'moderator');
        if (! auth()->user()?->isRootAdmin() && $role === 'root_admin') {
            $role = 'admin';
            $data['role'] = 'admin';
        }

        if (in_array($role, ['root_admin', 'admin'], true)) {
            $data['permissions'] = User::ROLE_DEFAULT_PERMISSIONS[$role];
        }

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->visible(fn (): bool => StaffResource::canDelete($this->getRecord())),
        ];
    }
}
