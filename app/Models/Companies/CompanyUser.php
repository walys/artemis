<?php

namespace App\Models\Companies;

use App\Models\AccessControl\Permission;
use App\Models\AccessControl\Role;
use App\Models\User;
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
}
