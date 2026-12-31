<?php

namespace App\Models\Audit;

use App\Models\Companies\Company;
use App\Models\Users\User;
use App\Models\Users\UserMaster;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    protected $table = 'audit_logs';

    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id',
        'user_master_id',
        'company_id',
        'auditable_type',
        'auditable_id',
        'event',
        'origin',
        'description',
        'previous_state',
        'new_state',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'previous_state' => 'array',
            'new_state' => 'array',
            'metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function userMaster(): BelongsTo
    {
        return $this->belongsTo(UserMaster::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}