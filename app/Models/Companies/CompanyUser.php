<?php

namespace App\Models\Companies;

use App\Models\AccessControl\Permission;
use App\Models\AccessControl\Role;
use App\Models\Users\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class CompanyUser extends Model
{
    protected $table = 'company_user';

    protected $fillable = [
        'company_id',
        'user_id',
        'is_owner',
    ];

    protected function casts(): array
    {
        return [
            'company_id' => 'integer',
            'user_id' => 'integer',
            'is_owner' => 'boolean',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(
            Role::class,
            'company_user_roles'
        )->withTimestamps();
    }

    public function individualPermissions(): BelongsToMany
    {
        return $this->belongsToMany(
            Permission::class,
            'company_user_permissions'
        )
            ->withPivot('effect')
            ->withTimestamps();
    }

    public function filials(): BelongsToMany
    {
        return $this->belongsToMany(
            Filial::class,
            'company_user_branches'
        )->withTimestamps();
    }

    /**
     * Verifica se o CompanyUser tem a permissão efetiva (regras 73–80).
     *
     * Precedência:
     * 1. Permissão individual com effect = deny → NEGA (prevalece sobre tudo)
     * 2. Permissão individual com effect = allow → PERMITE
     * 3. Permissão via role ativa → PERMITE
     * 4. Sem nada → NEGA
     *
     * Owner (is_owner = true) tem todas as permissões (regra 73).
     */
    public function hasPermission(string $code): bool
    {
        // Owner tem tudo (regra 73)
        if ($this->is_owner) {
            return true;
        }

        // Permissão individual (deny prevalece)
        $individual = $this->individualPermissions()
            ->where('code', $code)
            ->first();

        if ($individual !== null) {
            return $individual->pivot->effect === 'allow';
        }

        // Permissão via role ativa
        $viaRole = $this->roles()
            ->where('roles.is_active', true)
            ->whereHas('permissions', function ($query) use ($code) {
                $query->where('code', $code)
                    ->where('permissions.is_active', true);
            })
            ->exists();

        return $viaRole;
    }

    /**
     * Lista os codes de permissão efetivos do CompanyUser.
     * Útil para compartilhar com o front via Inertia.
     */
    public function effectivePermissionCodes(): array
    {
        if ($this->is_owner) {
            return Permission::query()
                ->where('is_active', true)
                ->pluck('code')
                ->all();
        }

        // Permissões via roles ativas
        $viaRoles = Permission::query()
            ->where('is_active', true)
            ->whereHas('roles', function ($query) {
                $query->where('roles.is_active', true)
                    ->whereHas('companyUsers', function ($q) {
                        $q->where('company_user.id', $this->id);
                    });
            })
            ->pluck('code')
            ->all();

        // Permissões individuais
        $individuals = $this->individualPermissions()
            ->where('permissions.is_active', true)
            ->get();

        $denied = $individuals
            ->filter(fn ($p) => $p->pivot->effect === 'deny')
            ->pluck('code')
            ->all();

        $allowed = $individuals
            ->filter(fn ($p) => $p->pivot->effect === 'allow')
            ->pluck('code')
            ->all();

        $codes = array_unique(array_merge($viaRoles, $allowed));
        $codes = array_values(array_diff($codes, $denied));

        return $codes;
    }
}
