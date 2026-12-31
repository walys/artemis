<?php

namespace App\Models\Subscriptions;

use App\Enums\Subscriptions\AuditOrigin;
use App\Enums\Subscriptions\SubscriptionEventType;
use App\Models\Companies\Company;
use App\Models\Users\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Users\UserMaster;

class SubscriptionAuditLog extends Model
{
    protected $table = 'subscription_audit_logs';

    public const UPDATED_AT = null;

    protected $fillable = [
        'company_id',
        'company_subscription_id',
        'event_type',
        'previous_state',
        'new_state',
        'origin',
        'user_id',
        'user_master_id',
        'justification',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'event_type' => SubscriptionEventType::class,
            'origin' => AuditOrigin::class,
            'previous_state' => 'array',
            'new_state' => 'array',
            'metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(
            CompanySubscription::class,
            'company_subscription_id'
        );
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function userMaster(): BelongsTo
    {
        return $this->belongsTo(UserMaster::class);
    }
}