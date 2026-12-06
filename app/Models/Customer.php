<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['tenant_id', 'user_id', 'customer_number', 'name', 'phone', 'email', 'is_member', 'membership_status', 'registered_at'])]
class Customer extends Model
{
    protected function casts(): array
    {
        return [
            'is_member' => 'boolean',
            'registered_at' => 'datetime',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function loyaltyTransactions(): HasMany
    {
        return $this->hasMany(LoyaltyTransaction::class);
    }

    public function rewardRedemptions(): HasMany
    {
        return $this->hasMany(RewardRedemption::class);
    }

    public function pointsBalance(): int
    {
        $activeProgram = LoyaltyProgram::query()
            ->where('tenant_id', $this->tenant_id)
            ->where('is_active', true)
            ->latest('id')
            ->get()
            ->first(fn (LoyaltyProgram $p): bool => $p->isCurrentlyRunning());

        if (! $activeProgram) {
            return 0;
        }

        return (int) $this->loyaltyTransactions()
            ->where('program_id', $activeProgram->id)
            ->sum('amount');
    }
}
