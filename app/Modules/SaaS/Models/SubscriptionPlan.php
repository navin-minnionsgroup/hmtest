<?php

namespace App\Modules\SaaS\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SubscriptionPlan extends Model
{
    use SoftDeletes;

    protected $fillable = ['code', 'name', 'description', 'price', 'billing_cycle', 'billing_cycle_days', 'is_active', 'is_public'];

    public function features()
    {
        return $this->hasMany(SubscriptionFeature::class);
    }
}
