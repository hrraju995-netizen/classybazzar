<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    public const STAFF_ROLES = [
        'root_admin' => 'Root Admin (Super Admin)',
        'admin' => 'Admin (Store Manager)',
        'moderator' => 'Moderator',
        'order_manager' => 'Order & Courier Staff',
        'catalog_manager' => 'Product & Catalog Editor',
    ];

    public const ADMIN_PERMISSIONS = [
        'orders' => 'Orders, Invoices & Couriers',
        'products' => 'Products & Inventory',
        'categories' => 'Categories & Subcategories',
        'coupons' => 'Coupons & Discounts',
        'customers' => 'Customers Management',
        'messages' => 'Contact Messages',
        'pages' => 'Pages & FAQ',
        'menus' => 'Navigation Menus',
        'settings' => 'Site Settings & Theme',
        'staff' => 'Users, Roles & Permissions',
    ];

    public const ROLE_DEFAULT_PERMISSIONS = [
        'root_admin' => ['orders', 'products', 'categories', 'coupons', 'customers', 'messages', 'pages', 'menus', 'settings', 'staff'],
        'admin' => ['orders', 'products', 'categories', 'coupons', 'customers', 'messages', 'pages', 'menus', 'settings', 'staff'],
        'moderator' => ['orders', 'products', 'categories', 'coupons', 'customers', 'messages', 'pages'],
        'order_manager' => ['orders', 'customers', 'messages'],
        'catalog_manager' => ['products', 'categories', 'coupons', 'pages'],
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'google_id',
        'avatar',
        'phone',
        'address',
        'city',
        'password',
        'is_admin',
        'role',
        'permissions',
        'auth_provider',
        'email_verified_at',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'permissions' => 'array',
        ];
    }

    public function isStaff(): bool
    {
        return (bool) $this->is_admin || array_key_exists((string) $this->role, self::STAFF_ROLES);
    }

    public function isRootAdmin(): bool
    {
        return $this->role === 'root_admin' || ((bool) $this->is_admin && ($this->role === null || $this->role === 'customer'));
    }

    public function hasAdminPermission(string $permission): bool
    {
        if (! $this->isStaff()) {
            return false;
        }

        if ($this->isRootAdmin() || $this->role === 'admin') {
            return true;
        }

        if (is_array($this->permissions) && count($this->permissions) > 0) {
            return in_array($permission, $this->permissions, true);
        }

        $defaults = self::ROLE_DEFAULT_PERMISSIONS[(string) $this->role] ?? [];

        return in_array($permission, $defaults, true);
    }

    public function canAccessAdminOrders(): bool
    {
        return $this->hasAdminPermission('orders');
    }

    /**
     * Only staff accounts may open the admin panel.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->isStaff();
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function wishlistItems(): HasMany
    {
        return $this->hasMany(WishlistItem::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /**
     * Link any guest orders placed with the same phone number or email to this customer account.
     */
    public function claimMatchingGuestOrders(): void
    {
        if (filled($this->phone)) {
            Order::query()
                ->whereNull('user_id')
                ->where('phone', $this->phone)
                ->update(['user_id' => $this->id]);
        }

        if (filled($this->email)) {
            Order::query()
                ->whereNull('user_id')
                ->whereRaw('LOWER(email) = ?', [mb_strtolower($this->email)])
                ->update(['user_id' => $this->id]);
        }
    }
}
