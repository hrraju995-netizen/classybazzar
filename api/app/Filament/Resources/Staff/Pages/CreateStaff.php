<?php

namespace App\Filament\Resources\Staff\Pages;

use App\Filament\Resources\Staff\StaffResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;

class CreateStaff extends CreateRecord
{
    protected static string $resource = StaffResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['is_admin'] = true;
        $data['auth_provider'] = 'email';
        $data['email_verified_at'] = now();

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
}
