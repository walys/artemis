<?php

namespace App\Models\Subscriptions;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubscriptionConsumption extends Model
{
    protected $table = 'subscription_consumption';

    protected $fillable = [
        'company_subscription_id',
        'metric',
        'cycle_start',
        'cycle_end',
        'consumed',
    ];

    protected function casts(): array
    {
        return [
            'cycle_start' => 'date',
            'cycle_end' => 'date',
            'consumed' => 'integer',
        ];
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(
            CompanySubscription::class,
            'company_subscription_id'
        );
    }
}