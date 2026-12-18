<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\MenuKey;
use App\Enums\RoleName;
use App\Enums\SidebarMenu;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'must_change_password', 'photo_path'])]
#[Hidden(['password', 'remember_token', 'face_descriptor'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, HasRoles;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'must_change_password' => 'boolean',
            'face_enrolled_at' => 'datetime',
        ];
    }

    /**
     * Public URL of the account photo; falls back to the linked employee's
     * photo, or null (the UI then shows the name initials).
     */
    public function photoUrl(): ?string
    {
        $path = $this->photoPath();

        // Streamed by the app (no public/storage link needed on the server).
        return $path ? route('profile.photo', ['v' => substr(md5($path), 0, 8)]) : null;
    }

    /** Stored path of the account photo, else the linked employee's photo; only if the file exists. */
    public function photoPath(): ?string
    {
        if ($this->photo_path && Storage::disk('public')->exists($this->photo_path)) {
            return $this->photo_path;
        }

        return $this->employee ? \App\Support\LototoEmployeePhoto::path($this->employee) : null;
    }

    public function employee(): HasOne
    {
        return $this->hasOne(Employee::class);
    }

    public function menuPermissions(): HasMany
    {
        return $this->hasMany(UserMenuPermission::class);
    }

    public function hiddenMenus(): HasMany
    {
        return $this->hasMany(UserHiddenMenu::class);
    }

    public function trustedDevices(): HasMany
    {
        return $this->hasMany(TrustedDevice::class);
    }

    public function hasFaceLoginEnabled(): bool
    {
        return $this->face_descriptor !== null;
    }

    /**
     * Whether this user may create/edit/delete within the given menu.
     * Every menu defaults to read-only (see MenuKey::editableByDefault())
     * unless an administrator has explicitly granted edit rights via the
     * User Management screen. Guest is hard-blocked here regardless of any
     * override that might exist, as a second layer of defense on top of
     * the Guest role simply never being granted Manage* permissions.
     */
    public function canEditMenu(MenuKey|string $menu): bool
    {
        if ($this->hasRole(RoleName::Guest->value)) {
            return false;
        }

        // Administrators configure this permission system for everyone
        // else - it would be self-defeating for it to ever lock them out.
        if ($this->hasRole(RoleName::Administrator->value)) {
            return true;
        }

        $menu = $menu instanceof MenuKey ? $menu : MenuKey::from($menu);

        $override = $this->relationLoaded('menuPermissions')
            ? $this->menuPermissions->firstWhere('menu_key', $menu->value)
            : $this->menuPermissions()->where('menu_key', $menu->value)->first();

        if ($override) {
            return (bool) $override->can_edit;
        }

        return $menu->editableByDefault() || $this->hasAnyPermission($menu->managePermissionValues());
    }

    /**
     * Whether an Administrator has hidden this sidebar menu from the user.
     * Administrators are never affected, so they can't lock themselves out.
     */
    public function isMenuHidden(SidebarMenu|string $menu): bool
    {
        if ($this->hasRole(RoleName::Administrator->value)) {
            return false;
        }

        $key = $menu instanceof SidebarMenu ? $menu->value : $menu;

        return in_array($key, $this->hiddenMenuKeys(), true);
    }

    /**
     * @return string[]
     */
    public function hiddenMenuKeys(): array
    {
        $rows = $this->relationLoaded('hiddenMenus') ? $this->hiddenMenus : $this->hiddenMenus()->get();

        return $rows->pluck('menu_key')->all();
    }
}
