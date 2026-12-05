<?php

namespace App\Models\Subscriptions;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubscriptionPayment extends Model
{
    protected $table = 'subscription_payments';

    protected $fillable = [
        'company_subscription_id',
        'amount',
        'currency',
        'payment_method',
        'gateway',
        'gateway_payment_id',
        'status',
        'due_at',
        'paid_at',
        'refunded_at',
        'metadata',
        'issued_at',
        'period_start',
        'period_end',
        'is_first_billing',
        'billing_adjustment_days',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'due_at' => 'datetime',
            'paid_at' => 'datetime',
            'refunded_at' => 'datetime',
            'metadata' => 'array',
            'issued_at' => 'datetime',
            'period_start' => 'date',
            'period_end' => 'date',
            'is_first_billing' => 'boolean',
            'billing_adjustment_days' => 'integer',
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
