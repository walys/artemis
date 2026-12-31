<?php

namespace App\Models\Subscriptions;

use App\Models\Companies\Company;
use App\Models\Users\User;
use App\Models\Users\UserMaster;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubscriptionNotification extends Model
{
    protected $table = 'subscription_notifications';

    protected $fillable = [
        'company_id',
        'company_subscription_id',
        'user_id',
        'user_master_id',
        'event_type',
        'title',
        'message',
        'is_critical',
        'read_at',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'is_critical' => 'boolean',
            'read_at' => 'datetime',
            'metadata' => 'array',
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

    public function markAsRead(): void
    {
        if ($this->read_at === null) {
            $this->update(['read_at' => now()]);
        }
    }
}