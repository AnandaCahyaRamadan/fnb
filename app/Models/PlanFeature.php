<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['plan_id', 'feature_key', 'feature_value'])]
class PlanFeature extends Model
{
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }
}
