<?php

namespace App\Models;

use App\Models\Doutores\Polo;
use App\Models\Doutores\Profile as DoutoresProfile;
use App\Support\DoutoresAuth;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Opções de vínculo eclesiástico no cadastro público.
     *
     * @var array<string, string>
     */
    public const MEMBERSHIP_LINKS = [
        'membro_batizado' => 'Membro batizado',
        'membro_nao_batizado' => 'Membro não batizado',
        'visitante' => 'Visitante',
        'outra_igreja' => 'Membro de outra igreja',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'birth_date',
        'congregation',
        'is_church_member',
        'is_active',
        'created_by',
        'manager_id',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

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
            'birth_date' => 'date',
            'is_church_member' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function roles(): MorphToMany
    {
        return $this->morphToMany(Role::class, 'model', 'model_has_roles', 'model_id', 'role_id');
    }

    /**
     * @param  string|Role|array<int, string|Role>|Collection<int, string|Role>  $roles
     */
    public function syncRoles(string|Role|array|Collection $roles): static
    {
        $names = collect(is_array($roles) || $roles instanceof Collection ? $roles : [$roles])
            ->map(fn ($role) => $role instanceof Role ? $role->name : (string) $role)
            ->filter()
            ->unique()
            ->values();

        $ids = Role::query()
            ->where('guard_name', 'web')
            ->whereIn('name', $names)
            ->pluck('id');

        $this->roles()->sync($ids);
        $this->unsetRelation('roles');

        return $this;
    }

    public function isSuperAdmin(): bool
    {
        return $this->roles->contains('name', 'super_admin');
    }

    public function isAdmin(): bool
    {
        return $this->roles->contains('name', 'admin');
    }

    /**
     * Super Admin ou Admin: acesso total ao painel (exceto exclusão do Super Admin).
     */
    public function hasFullAdminAccess(): bool
    {
        return $this->hasAnyRoleName(['super_admin', 'admin']);
    }

    public function isManager(): bool
    {
        return $this->roles->contains('name', 'manager');
    }

    public function isCollaborator(): bool
    {
        return $this->roles->contains('name', 'collaborator');
    }

    public function isFotografiaLider(): bool
    {
        return $this->roles->contains('name', 'fotografia_lider');
    }

    public function isFotografiaColaborador(): bool
    {
        return $this->roles->contains('name', 'fotografia_colaborador');
    }

    /**
     * Qualquer perfil do ministério de fotografia (líder ou colaborador).
     */
    public function isFotografia(): bool
    {
        return $this->hasAnyRoleName(['fotografia_lider', 'fotografia_colaborador']);
    }

    public function isMember(): bool
    {
        return $this->roles->contains('name', 'member');
    }

    /**
     * Contas com papel de membro do site (cadastro público).
     */
    public function scopeMembers($query)
    {
        return $query->whereHas('roles', fn ($q) => $q->where('name', 'member'));
    }

    /**
     * Contas com acesso ao painel administrativo.
     */
    public function scopeAdmins($query)
    {
        return $query->whereHas(
            'roles',
            fn ($q) => $q->whereIn('name', [
                'super_admin',
                'admin',
                'manager',
                'collaborator',
                'fotografia_lider',
                'fotografia_colaborador',
            ])
        );
    }

    /**
     * Papéis do painel administrativo.
     */
    public function canAccessAdminPanel(): bool
    {
        return $this->hasAnyRoleName([
            'super_admin',
            'admin',
            'manager',
            'collaborator',
            'fotografia_lider',
            'fotografia_colaborador',
        ]);
    }

    public function doutoresProfile(): HasOne
    {
        return $this->hasOne(DoutoresProfile::class);
    }

    public function doutoresPolos(): BelongsToMany
    {
        return $this->belongsToMany(Polo::class, 'doutores_coordenador_polo', 'user_id', 'polo_id')
            ->withTimestamps();
    }

    /**
     * @return list<string>
     */
    public function doutoresRoleNames(): array
    {
        return $this->roles
            ->pluck('name')
            ->filter(fn (string $name) => in_array($name, DoutoresAuth::doutoresRoleNames(), true))
            ->values()
            ->all();
    }

    /**
     * Atualiza apenas papéis doutores_*, preservando papéis do CMS/site no mesmo usuário.
     * O mesmo e-mail pode operar nos dois portais; a separação é por guard + papel.
     *
     * @param  list<string>  $doutoresRoles
     */
    public function syncDoutoresRoles(array $doutoresRoles): static
    {
        $allowed = DoutoresAuth::doutoresRoleNames();
        $doutoresRoles = array_values(array_unique(array_filter(
            $doutoresRoles,
            fn ($r) => is_string($r) && in_array($r, $allowed, true)
        )));

        $this->loadMissing('roles');
        $siteRoles = $this->roles
            ->pluck('name')
            ->reject(fn (string $name) => in_array($name, $allowed, true))
            ->values()
            ->all();

        return $this->syncRoles(array_values(array_unique(array_merge($siteRoles, $doutoresRoles))));
    }

    /**
     * Atualiza o papel do CMS/site, preservando papéis doutores_* no mesmo usuário.
     *
     * @param  list<string>|string  $siteRoles
     */
    public function syncSiteRoles(array|string $siteRoles): static
    {
        $allowedDoutores = DoutoresAuth::doutoresRoleNames();
        $siteRoles = array_values(array_unique(array_filter(
            is_array($siteRoles) ? $siteRoles : [$siteRoles],
            fn ($r) => is_string($r) && $r !== '' && ! in_array($r, $allowedDoutores, true)
        )));

        $this->loadMissing('roles');
        $doutoresRoles = $this->doutoresRoleNames();

        return $this->syncRoles(array_values(array_unique(array_merge($siteRoles, $doutoresRoles))));
    }

    public function hasDoutoresAccess(): bool
    {
        return DoutoresAuth::canAccessDoutoresLogin($this);
    }

    /**
     * @return list<string>
     */
    public function doutoresPerfis(): array
    {
        return DoutoresAuth::availablePerfis($this);
    }

    public function canActAsDoutoresAdmin(): bool
    {
        return DoutoresAuth::canActAsAdmin($this);
    }

    public function isDoutoresAdmin(): bool
    {
        $this->loadMissing('roles');

        return $this->hasAnyRoleName([DoutoresAuth::ROLE_ADMIN]);
    }

    /**
     * No módulo Doutores, o administrador edita a própria conta e as de usuários abaixo dele.
     * Outros administradores ficam fora do alcance.
     */
    public function canManageDoutoresUser(User $target): bool
    {
        if ((int) $this->id === (int) $target->id) {
            return true;
        }

        return ! $target->isDoutoresAdmin();
    }

    /**
     * Senha: a própria, ou a de usuários que não são administradores do módulo.
     */
    public function canChangeDoutoresPassword(User $target): bool
    {
        return $this->canManageDoutoresUser($target);
    }

    public function adminHomeRouteName(): string
    {
        return $this->shouldSeeAdminDashboard()
            ? 'admin.dashboard'
            : 'admin.galeria.index';
    }

    /**
     * Membro ativo do site (papel member + conta ativa).
     */
    public function isActiveMember(): bool
    {
        return $this->isMember() && (bool) ($this->is_active ?? true);
    }

    /**
     * Pode autenticar no site (/entrar): membro ativo ou usuário ativo do painel.
     */
    public function canUseSiteAuth(): bool
    {
        if (! (bool) ($this->is_active ?? true)) {
            return false;
        }

        return $this->isMember() || $this->canAccessAdminPanel();
    }

    /**
     * Pode usar a busca facial na galeria (mesma regra do login do site).
     */
    public function canUseFaceSearch(): bool
    {
        return $this->canUseSiteAuth();
    }

    public function isMinor(): bool
    {
        if (! $this->birth_date) {
            return false;
        }

        return $this->birth_date->age < 18;
    }

    public function membershipLinkLabel(): string
    {
        if (! is_string($this->congregation) || $this->congregation === '') {
            return '—';
        }

        return self::MEMBERSHIP_LINKS[$this->congregation] ?? $this->congregation;
    }

    public static function isBaptizedMembershipLink(string $link): bool
    {
        return $link === 'membro_batizado';
    }

    public function canManageGaleria(): bool
    {
        return $this->hasAnyRoleName([
            'super_admin',
            'admin',
            'manager',
            'fotografia_lider',
            'fotografia_colaborador',
        ]);
    }

    /**
     * Gestão plena de álbuns: criar, editar qualquer um e remover.
     * (Não inclui upload/capa/remoção de fotos — isso é canManageGaleria.)
     */
    public function canManageGalleryAlbums(): bool
    {
        return $this->hasAnyRoleName([
            'super_admin',
            'admin',
            'manager',
            'fotografia_lider',
        ]);
    }

    public function canCreateGalleryAlbums(): bool
    {
        return $this->canManageGalleryAlbums() || $this->isFotografiaColaborador();
    }

    public function canEditGalleryAlbum(GalleryAlbum $album): bool
    {
        if ($this->canManageGalleryAlbums()) {
            return true;
        }

        return $this->isFotografiaColaborador()
            && (int) $album->created_by === (int) $this->id;
    }

    public function canDeleteGalleryAlbum(GalleryAlbum $album): bool
    {
        return $this->canManageGalleryAlbums();
    }

    /**
     * Combinar/mesclar álbuns: admin, super-admin, gestor e líder de fotografia.
     */
    public function canMergeGalleryAlbums(): bool
    {
        return $this->canManageGalleryAlbums();
    }

    /**
     * Definir fotos e enquadramento do carrossel público da galeria.
     * Somente super admin, admin e líder de fotografia.
     */
    public function canManageGalleryCarousel(): bool
    {
        return $this->hasAnyRoleName([
            'super_admin',
            'admin',
            'fotografia_lider',
        ]);
    }

    /**
     * Criar/editar álbum privado, senha e remover privacidade:
     * super admin, admin e líder de fotografia.
     */
    public function canManageGalleryAlbumPrivacy(): bool
    {
        return $this->hasAnyRoleName([
            'super_admin',
            'admin',
            'fotografia_lider',
        ]);
    }

    /**
     * Colaborador de fotografia só usa a Galeria — sem dashboard/Início.
     */
    public function shouldSeeAdminDashboard(): bool
    {
        if (! $this->isFotografiaColaborador()) {
            return true;
        }

        return $this->hasAnyRoleName([
            'super_admin',
            'admin',
            'manager',
            'collaborator',
            'fotografia_lider',
        ]);
    }

    /**
     * Conta protegida: Super Admin não pode ser excluído.
     */
    public function isProtectedFromDeletion(): bool
    {
        return $this->isSuperAdmin();
    }

    /**
     * Quem pode editar/gerenciar esta conta no painel de usuários.
     * - Super Admin gerencia todos
     * - Ninguém além do Super Admin gerencia o Super Admin
     * - Admin não gerencia outro Admin (pode gerenciar a si e perfis inferiores)
     */
    public function canManageUser(User $target): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        if ($target->isSuperAdmin()) {
            return false;
        }

        if ($this->isAdmin()) {
            if ($target->isAdmin() && $target->id !== $this->id) {
                return false;
            }

            return true;
        }

        if ($this->isManager() || $this->isFotografiaLider()) {
            return $target->manager_id === $this->id || $target->id === $this->id;
        }

        return $target->id === $this->id;
    }

    /**
     * @param  array<int, string>  $roles
     */
    public function hasAnyRoleName(array $roles): bool
    {
        return $this->roles->whereIn('name', $roles)->isNotEmpty();
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(self::class, 'created_by');
    }

    public function createdUsers(): HasMany
    {
        return $this->hasMany(self::class, 'created_by');
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(self::class, 'manager_id');
    }

    public function collaborators(): HasMany
    {
        return $this->hasMany(self::class, 'manager_id');
    }

    public function pages(): BelongsToMany
    {
        return $this->belongsToMany(CmsPage::class, 'cms_page_user')
            ->withPivot(['can_access', 'can_edit', 'can_approve'])
            ->withTimestamps();
    }

    public function canAccessPage(string $routeName): bool
    {
        return $this->pagePivot($routeName)['can_access'] ?? false;
    }

    public function canEditPage(string $routeName): bool
    {
        return $this->pagePivot($routeName)['can_edit'] ?? false;
    }

    public function canApprovePage(string $routeName): bool
    {
        return $this->pagePivot($routeName)['can_approve'] ?? false;
    }

    /**
     * @return array{can_access:bool,can_edit:bool,can_approve:bool}|null
     */
    protected function pagePivot(string $routeName): ?array
    {
        static $cache = [];
        $key = $this->id.':'.$routeName;

        if (array_key_exists($key, $cache)) {
            return $cache[$key];
        }

        $page = CmsPage::query()->where('route_name', $routeName)->first();
        if (! $page) {
            return $cache[$key] = null;
        }

        $pivot = $this->pages()
            ->where('cms_pages.id', $page->id)
            ->first()
            ?->pivot;

        if (! $pivot) {
            return $cache[$key] = null;
        }

        return $cache[$key] = [
            'can_access' => (bool) $pivot->can_access,
            'can_edit' => (bool) $pivot->can_edit,
            'can_approve' => (bool) $pivot->can_approve,
        ];
    }
}
