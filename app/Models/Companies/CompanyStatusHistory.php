<?php

namespace App\Models\Companies;

use App\Models\Users\UserMaster;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompanyStatusHistory extends Model
{
    protected $table = 'company_status_histories';

    protected $fillable = [
        'company_id',
        'user_master_id',
        'action',
        'reason',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function userMaster(): BelongsTo
    {
        return $this->belongsTo(UserMaster::class, 'user_master_id');
    }
}