<?php

namespace App\Filament\Resources\Staff;

use App\Filament\Resources\Staff\Pages\CreateStaff;
use App\Filament\Resources\Staff\Pages\EditStaff;
use App\Filament\Resources\Staff\Pages\ListStaff;
use App\Models\User;
use BackedEnum;
use Filament\Actions\BulkAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;

class StaffResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationLabel = 'Users & Roles';

    protected static ?string $modelLabel = 'Staff / Admin User';

    protected static ?string $pluralModelLabel = 'Admin Users & Roles';

    protected static ?string $slug = 'staff-users';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static \UnitEnum|string|null $navigationGroup = 'Users & Security';

    protected static ?int $navigationSort = 40;

    protected static ?string $recordTitleAttribute = 'name';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasAdminPermission('staff');
    }

    public static function canDelete(Model $record): bool
    {
        /** @var User|null $actor */
        $actor = auth()->user();
        if (! $actor || ! $record instanceof User) {
            return false;
        }
        if ($actor->id === $record->id) {
            return false;
        }
        if ($record->isRootAdmin() && ! $actor->isRootAdmin()) {
            return false;
        }

        return $actor->hasAdminPermission('staff');
    }

    public static function canEdit(Model $record): bool
    {
        /** @var User|null $actor */
        $actor = auth()->user();
        if (! $actor || ! $record instanceof User) {
            return false;
        }
        if ($record->isRootAdmin() && ! $actor->isRootAdmin()) {
            return false;
        }

        return $actor->hasAdminPermission('staff');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where(function (Builder $query) {
                $query->where('is_admin', true)
                    ->orWhereIn('role', array_keys(User::STAFF_ROLES));
            });
    }

    public static function getNavigationBadge(): ?string
    {
        $count = static::getEloquentQuery()->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'info';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Grid::make(['default' => 1, 'xl' => 3])->schema([
                    Group::make([
                        Section::make('Staff Member Details')
                            ->description('Create or update an Admin, Moderator, or Store Staff login account.')
                            ->icon('heroicon-o-identification')
                            ->columns(2)
                            ->schema([
                                TextInput::make('name')
                                    ->label('Full Name')
                                    ->prefixIcon('heroicon-o-user')
                                    ->required()
                                    ->maxLength(120),

                                TextInput::make('email')
                                    ->label('Login Email Address')
                                    ->prefixIcon('heroicon-o-envelope')
                                    ->email()
                                    ->required()
                                    ->maxLength(180)
                                    ->unique(ignoreRecord: true),

                                TextInput::make('phone')
                                    ->label('Mobile Number (Optional)')
                                    ->prefixIcon('heroicon-o-phone')
                                    ->placeholder('017XXXXXXXX')
                                    ->maxLength(20)
                                    ->unique(ignoreRecord: true),

                                Select::make('role')
                                    ->label('Assigned Role')
                                    ->prefixIcon('heroicon-o-shield-check')
                                    ->native(false)
                                    ->required()
                                    ->options(function (): array {
                                        $roles = User::STAFF_ROLES;
                                        if (! auth()->user()?->isRootAdmin()) {
                                            unset($roles['root_admin']);
                                        }

                                        return $roles;
                                    })
                                    ->default('moderator')
                                    ->live()
                                    ->afterStateUpdated(function ($state, $set) {
                                        if (isset(User::ROLE_DEFAULT_PERMISSIONS[$state])) {
                                            $set('permissions', User::ROLE_DEFAULT_PERMISSIONS[$state]);
                                        }
                                    }),
                            ]),

                        Section::make('Module Access Permissions')
                            ->description('Control which sections of the Admin Panel this Moderator or Staff member can view and manage. Root Admin and Admin automatically receive full access.')
                            ->icon('heroicon-o-key')
                            ->schema([
                                CheckboxList::make('permissions')
                                    ->label('Allowed Admin Sections')
                                    ->options(User::ADMIN_PERMISSIONS)
                                    ->columns(2)
                                    ->bulkToggleable()
                                    ->default(User::ROLE_DEFAULT_PERMISSIONS['moderator'])
                                    ->disabled(fn ($get): bool => in_array($get('role'), ['root_admin', 'admin'], true))
                                    ->helperText('Check or uncheck individual sections for Moderators and Staff.'),
                            ]),
                    ])->columnSpan(['xl' => 2]),

                    Group::make([
                        Section::make('Login Password')
                            ->description('Set or change the password used to sign in at /admin/login.')
                            ->icon('heroicon-o-lock-closed')
                            ->schema([
                                TextInput::make('password')
                                    ->label('Password')
                                    ->prefixIcon('heroicon-o-key')
                                    ->password()
                                    ->revealable()
                                    ->minLength(6)
                                    ->dehydrateStateUsing(fn (string $state): string => Hash::make($state))
                                    ->dehydrated(fn (?string $state): bool => filled($state))
                                    ->required(fn (string $operation): bool => $operation === 'create')
                                    ->helperText('Minimum 6 characters. Leave blank while editing to keep current password.'),
                            ]),
                    ])->columnSpan(['xl' => 1]),
                ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Name')
                    ->weight('bold')
                    ->searchable()
                    ->description(fn (User $record): ?string => $record->phone),

                TextColumn::make('email')
                    ->label('Login Email')
                    ->searchable()
                    ->copyable(),

                TextColumn::make('role')
                    ->label('Role')
                    ->badge()
                    ->formatStateUsing(fn ($state, User $record): string => User::STAFF_ROLES[$state] ?? ($record->is_admin ? 'Root Admin' : ucfirst((string) $state)))
                    ->color(fn ($state): string => match ($state) {
                        'root_admin' => 'danger',
                        'admin' => 'warning',
                        'moderator' => 'info',
                        'order_manager' => 'success',
                        default => 'gray',
                    }),

                TextColumn::make('permissions_summary')
                    ->label('Access')
                    ->state(function (User $record): string {
                        if ($record->isRootAdmin() || $record->role === 'admin') {
                            return 'Full Access (All Modules)';
                        }
                        $perms = is_array($record->permissions) && count($record->permissions) > 0
                            ? $record->permissions
                            : (User::ROLE_DEFAULT_PERMISSIONS[(string) $record->role] ?? []);

                        return count($perms) . ' module(s)';
                    })
                    ->badge()
                    ->color('gray'),

                TextColumn::make('created_at')
                    ->label('Added')
                    ->dateTime('d M Y')
                    ->sortable(),
            ])
            ->defaultSort('id', 'asc')
            ->filters([
                SelectFilter::make('role')
                    ->options(User::STAFF_ROLES),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->visible(fn (User $record): bool => static::canDelete($record)),
            ])
            ->toolbarActions([
                BulkAction::make('deleteSelectedStaff')
                    ->label('Delete Selected')
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->button()
                    ->requiresConfirmation()
                    ->modalHeading('Delete selected staff accounts?')
                    ->modalDescription('Your own account and Root Admin accounts will be kept safe automatically.')
                    ->modalSubmitActionLabel('Yes, Delete Selected')
                    ->action(function (Collection $records): void {
                        $deleted = 0;
                        foreach ($records as $record) {
                            if ($record instanceof User && static::canDelete($record)) {
                                $record->delete();
                                $deleted++;
                            }
                        }

                        Notification::make()
                            ->success()
                            ->title($deleted . ' staff account(s) deleted')
                            ->send();
                    })
                    ->deselectRecordsAfterCompletion(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStaff::route('/'),
            'create' => CreateStaff::route('/create'),
            'edit' => EditStaff::route('/{record}/edit'),
        ];
    }
}
