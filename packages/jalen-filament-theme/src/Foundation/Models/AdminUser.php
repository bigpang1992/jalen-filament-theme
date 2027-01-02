<?php

namespace Jalen\FilamentTheme\Foundation\Models;

use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthentication;
use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthenticationRecovery;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthenticationRecovery;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasAvatar;
use Filament\Models\Contracts\HasName;
use Filament\Panel;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Jalen\FilamentTheme\Foundation\FoundationConfig;
use Jalen\FilamentTheme\Security\InitialPasswordGate;

/**
 * 后台管理员（admin_users），Dcat 遗留 RBAC 表结构。
 *
 * @property int $id
 * @property string $username
 * @property string $password
 * @property string|null $name
 * @property string|null $avatar
 * @property string|null $locale
 */
class AdminUser extends Authenticatable implements FilamentUser, HasAppAuthentication, HasAppAuthenticationRecovery, HasAvatar, HasName
{
    use InteractsWithAppAuthentication;
    use InteractsWithAppAuthenticationRecovery;
    use Notifiable;

    protected $table = 'admin_users';

    protected $fillable = [
        'username',
        'password',
        'name',
        'avatar',
        'locale',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'password' => 'hashed',
    ];

    /** @var array<int, string>|null */
    protected ?array $permissionSlugsCache = null;

    /** @var array<int, int>|null */
    protected ?array $menuIdsCache = null;

    /** @var array<string, int>|null */
    protected ?array $menuIdByUriCache = null;

    /** @var array{0: string, 1: string|null}|null 头像路径 => URL；顶栏 / 菜单一次请求会取多次，避免反复 stat 磁盘 */
    protected ?array $avatarUrlCache = null;

    protected static function booted(): void
    {
        static::deleting(function (AdminUser $user): void {
            $user->roles()->detach();
        });

        static::updated(function (AdminUser $user): void {
            if (! $user->wasChanged('password') || ! session()->isStarted()) {
                return;
            }

            $auth = auth(FoundationConfig::$guard)->user();

            if ($auth instanceof self && (int) $auth->getKey() === (int) $user->getKey()) {
                InitialPasswordGate::forget();
            }
        });
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(AdminRole::class, 'admin_role_users', 'user_id', 'role_id');
    }

    /** @return array<int, string> */
    public function permissionSlugs(): array
    {
        if ($this->permissionSlugsCache !== null) {
            return $this->permissionSlugsCache;
        }

        $slugs = [];

        foreach ($this->roles()->with('permissions')->get() as $role) {
            if ($role->slug === 'administrator') {
                return $this->permissionSlugsCache = ['*'];
            }

            foreach ($role->permissions as $permission) {
                $slugs[] = $permission->slug;
            }
        }

        return $this->permissionSlugsCache = array_values(array_unique($slugs));
    }

    public function isSuperAdmin(): bool
    {
        return in_array('*', $this->permissionSlugs(), true);
    }

    public function hasPermission(string $slug): bool
    {
        $slugs = $this->permissionSlugs();

        return in_array('*', $slugs, true) || in_array($slug, $slugs, true);
    }

    public function hasAnyPermission(): bool
    {
        return $this->permissionSlugs() !== [];
    }

    /** @return array<int, int> */
    public function menuIds(): array
    {
        if ($this->menuIdsCache !== null) {
            return $this->menuIdsCache;
        }

        $ids = [];

        foreach ($this->roles()->with('menus')->get() as $role) {
            foreach ($role->menus as $menu) {
                $ids[] = (int) $menu->id;
            }
        }

        return $this->menuIdsCache = array_values(array_unique($ids));
    }

    /**
     * 判定当前管理员是否允许访问 Cluster 下的子菜单（同时用于隐藏顶部子导航标签与拦截直连 URL）。
     * 兼容仅勾选 Cluster 父入口、尚未细分勾选子页的存量角色，以及未绑定任何菜单的纯权限角色。
     *
     * @param  list<string>  $siblingSubUris
     */
    public function canAccessClusterSubMenu(string $clusterUri, string $subUri, array $siblingSubUris = []): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        $allowed = $this->menuIds();
        if ($allowed === []) {
            return true;
        }

        $uriMap = $this->menuIdByUriMap();
        $subId = $uriMap[ltrim(trim($subUri), '/')] ?? null;

        if ($subId === null || in_array($subId, $allowed, true)) {
            return true;
        }

        foreach ($siblingSubUris as $siblingUri) {
            $siblingId = $uriMap[ltrim(trim($siblingUri), '/')] ?? null;
            if ($siblingId !== null && in_array($siblingId, $allowed, true)) {
                return false;
            }
        }

        $clusterId = $uriMap[ltrim(trim($clusterUri), '/')] ?? null;

        return $clusterId !== null && in_array($clusterId, $allowed, true);
    }

    /** @return array<string, int> */
    private function menuIdByUriMap(): array
    {
        if ($this->menuIdByUriCache !== null) {
            return $this->menuIdByUriCache;
        }

        $map = [];
        foreach (AdminMenu::query()->whereNotNull('uri')->where('uri', '!=', '')->get(['id', 'uri']) as $row) {
            $uri = ltrim(trim((string) $row->uri), '/');
            if ($uri !== '') {
                $map[$uri] = (int) $row->id;
            }
        }

        return $this->menuIdByUriCache = $map;
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->hasAnyPermission();
    }

    public function getFilamentName(): string
    {
        return filled($this->name) ? (string) $this->name : (string) $this->username;
    }

    public function getFilamentAvatarUrl(): ?string
    {
        if (blank($this->avatar)) {
            return null;
        }

        $avatar = (string) $this->avatar;

        if (str_starts_with($avatar, 'http://') || str_starts_with($avatar, 'https://')) {
            return $avatar;
        }

        if ($this->avatarUrlCache !== null && $this->avatarUrlCache[0] === $avatar) {
            return $this->avatarUrlCache[1];
        }

        $url = null;

        if (Storage::disk('public')->exists($avatar)) {
            $url = Storage::disk('public')->url($avatar);
        } else {
            $relative = ltrim($avatar, '/');
            if ($relative !== '' && is_file(public_path($relative))) {
                $url = asset($relative);
            }
        }

        $this->avatarUrlCache = [$avatar, $url];

        return $url;
    }

    public function getAppAuthenticationHolderName(): string
    {
        return (string) $this->username;
    }
}
