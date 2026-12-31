<?php

namespace App\Models\Companies;

use App\Models\Settings\Country;
use App\Models\Companies\Filial;
use App\Models\Subscriptions\CompanySubscription;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Users\User;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use App\Models\Companies\CompanyStatusHistory;

class Company extends Model
{
    protected $table = 'companies';

    protected $fillable = [
        'country_id',
        'name',
        'cnpj',
        'website',
        'description',
        'street',
        'number',
        'district',
        'city',
        'state',
        'details',
        'cep',
        'phone',
        'profile_completed_at',
        'is_blocked',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'profile_completed_at' => 'datetime',
            'is_blocked' => 'boolean',
        ];
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function filials(): HasMany
    {
        return $this->hasMany(Filial::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(CompanySubscription::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->withPivot('is_owner')
            ->withTimestamps();

        //Para consultar se um usuário é responsável:
        //  $owner = $company->users()
        // ->wherePivot('is_owner', true)
        // ->first();
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(CompanyStatusHistory::class);
    }

    public function companyUsers(): HasMany
    {
        return $this->hasMany(CompanyUser::class);
    }
}
