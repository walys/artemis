<?php

namespace App\Models\Subscriptions;

use App\Enums\Subscriptions\SubscriptionStatus;
use App\Models\Companies\Company;
use App\Models\Plans\CompanyPlanOverride;
use App\Models\Plans\Plan;
use App\Models\Users\UserMaster;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CompanySubscription extends Model
{
    protected $table = 'company_subscriptions';

    protected $fillable = [
        'company_id',
        'plan_id',
        'downgrade_plan_id',
        'downgrade_scheduled_at',
        'replaces_subscription_id',
        'replaced_by_subscription_id',
        'currency',
        'billing_interval',
        'amount',
        'credit_balance',
        'status',
        'started_at',
        'current_period_start',
        'current_period_end',
        'grace_period_ends_at',
        'trial_ends_at',
        'courtesy_ends_at',
        'courtesy_granted_by',
        'courtesy_reason',
        'cancel_at_period_end',
        'canceled_at',
        'ended_at',
        'first_billing_adjustment_applied',
        'billing_day',
        'billing_day_defined_at',
        'max_exams',
        'max_laboratories',
        'max_users',
        'max_branches',
        'reports',
        'financial_management',
        'custom_branding',
        'data_export',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'credit_balance' => 'integer',
            'status' => SubscriptionStatus::class,
            'cancel_at_period_end' => 'boolean',
            'started_at' => 'datetime',
            'current_period_start' => 'datetime',
            'current_period_end' => 'datetime',
            'grace_period_ends_at' => 'datetime',
            'trial_ends_at' => 'datetime',
            'courtesy_ends_at' => 'datetime',
            'canceled_at' => 'datetime',
            'ended_at' => 'datetime',
            'downgrade_scheduled_at' => 'datetime',
            'first_billing_adjustment_applied' => 'boolean',
            'billing_day' => 'integer',
            'billing_day_defined_at' => 'datetime',
            'max_exams' => 'integer',
            'max_laboratories' => 'integer',
            'max_users' => 'integer',
            'max_branches' => 'integer',
            'reports' => 'boolean',
            'financial_management' => 'boolean',
            'custom_branding' => 'boolean',
            'data_export' => 'boolean',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function downgradePlan(): BelongsTo
    {
        return $this->belongsTo(Plan::class, 'downgrade_plan_id');
    }

    public function courtesyGrantedBy(): BelongsTo
    {
        return $this->belongsTo(UserMaster::class, 'courtesy_granted_by');
    }

    public function replaces(): BelongsTo
    {
        return $this->belongsTo(self::class, 'replaces_subscription_id');
    }

    public function replacedBy(): BelongsTo
    {
        return $this->belongsTo(self::class, 'replaced_by_subscription_id');
    }

    public function overrides(): HasMany
    {
        return $this->hasMany(
            CompanyPlanOverride::class,
            'company_subscription_id'
        );
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SubscriptionPayment::class);
    }

    public function consumption(): HasMany
    {
        return $this->hasMany(SubscriptionConsumption::class);
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(SubscriptionAuditLog::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(SubscriptionNotification::class);
    }

    public function isAccessible(): bool
    {
        return $this->status instanceof SubscriptionStatus
            && $this->status->isAccessible();
    }
}