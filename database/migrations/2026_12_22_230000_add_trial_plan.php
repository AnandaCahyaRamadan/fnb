<?php

use App\Models\Plan;
use App\Models\PlanFeature;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        if (Plan::query()->whereRaw('LOWER(name) = ?', ['trial'])->exists()) {
            return;
        }

        $plan = Plan::query()->create([
            'name' => 'Trial',
            'price' => 0,
            'billing_cycle' => 'monthly',
            'is_active' => true,
        ]);

        foreach ([
            'max_branches' => '1',
            'max_users' => '3',
            'loyalty_module' => 'false',
            'accounting_module' => 'basic',
        ] as $key => $value) {
            PlanFeature::query()->create([
                'plan_id' => $plan->id,
                'feature_key' => $key,
                'feature_value' => $value,
            ]);
        }
    }

    public function down(): void
    {
        $plan = Plan::query()->whereRaw('LOWER(name) = ?', ['trial'])->first();
        if ($plan && ! $plan->subscriptions()->exists()) {
            $plan->features()->delete();
            $plan->delete();
        }
    }
};
