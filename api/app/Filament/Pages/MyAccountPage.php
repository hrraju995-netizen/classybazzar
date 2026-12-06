<?php

namespace App\Filament\Pages;

use App\Models\User;
use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class MyAccountPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserCircle;

    protected static ?string $navigationLabel = 'Account & Password';

    protected static ?string $title = 'My Account & Security';

    protected static ?string $slug = 'my-account';

    protected static \UnitEnum|string|null $navigationGroup = 'Users & Security';

    protected static ?int $navigationSort = 41;

    protected string $view = 'filament.pages.my-account';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        /** @var User|null $user */
        $user = auth()->user();

        return (bool) ($user && $user->isStaff());
    }

    public function mount(): void
    {
        /** @var User $user */
        $user = auth()->user();

        $this->form->fill([
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'current_password' => '',
            'new_password' => '',
            'new_password_confirmation' => '',
        ]);
    }

    public function form(Schema $schema): Schema
    {
        /** @var User $user */
        $user = auth()->user();

        return $schema
            ->statePath('data')
            ->components([
                Grid::make(['default' => 1, 'lg' => 2])->schema([
                    Section::make('Profile & Login Email')
                        ->description('Update your display name, login email address, and mobile number.')
                        ->icon('heroicon-o-user-circle')
                        ->schema([
                            TextInput::make('name')
                                ->label('Full Name')
                                ->prefixIcon('heroicon-o-user')
                                ->required()
                                ->maxLength(120),

                            TextInput::make('email')
                                ->label('Admin Login Email')
                                ->prefixIcon('heroicon-o-envelope')
                                ->email()
                                ->required()
                                ->maxLength(180)
                                ->rules([
                                    Rule::unique('users', 'email')->ignore($user->id),
                                ]),

                            TextInput::make('phone')
                                ->label('Mobile Number (Optional)')
                                ->prefixIcon('heroicon-o-phone')
                                ->maxLength(20)
                                ->rules([
                                    Rule::unique('users', 'phone')->ignore($user->id),
                                ]),
                        ]),

                    Section::make('Change Password')
                        ->description('Enter your current password and a new password to update your login credentials. Leave blank to keep your current password.')
                        ->icon('heroicon-o-lock-closed')
                        ->schema([
                            TextInput::make('current_password')
                                ->label('Current Password')
                                ->prefixIcon('heroicon-o-key')
                                ->password()
                                ->revealable()
                                ->helperText('Required when setting a new password.'),

                            TextInput::make('new_password')
                                ->label('New Password')
                                ->prefixIcon('heroicon-o-lock-closed')
                                ->password()
                                ->revealable()
                                ->minLength(6)
                                ->same('new_password_confirmation'),

                            TextInput::make('new_password_confirmation')
                                ->label('Confirm New Password')
                                ->prefixIcon('heroicon-o-lock-closed')
                                ->password()
                                ->revealable(),
                        ]),
                ]),
            ]);
    }

    public function save(): void
    {
        /** @var User $user */
        $user = auth()->user();
        $state = $this->form->getState();

        if (filled($state['new_password'] ?? null)) {
            if (! filled($state['current_password'] ?? null) || ! Hash::check((string) $state['current_password'], (string) $user->password)) {
                Notification::make()
                    ->danger()
                    ->title('Current password is incorrect')
                    ->body('Please enter your existing password accurately to set a new password.')
                    ->send();

                return;
            }
        }

        $updates = [
            'name' => trim((string) $state['name']),
            'email' => mb_strtolower(trim((string) $state['email'])),
            'phone' => filled($state['phone'] ?? null) ? trim((string) $state['phone']) : null,
        ];

        if (filled($state['new_password'] ?? null)) {
            $updates['password'] = (string) $state['new_password'];
        }

        $user->update($updates);
        $user->refresh();

        if (filled($state['new_password'] ?? null) && request()->hasSession()) {
            request()->session()->put([
                'password_hash_' . auth()->getDefaultDriver() => $user->getAuthPassword(),
                'password_hash_web' => $user->getAuthPassword(),
            ]);
        }

        $this->form->fill([
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'current_password' => '',
            'new_password' => '',
            'new_password_confirmation' => '',
        ]);

        Notification::make()
            ->success()
            ->title('Account credentials updated successfully')
            ->send();
    }
}
