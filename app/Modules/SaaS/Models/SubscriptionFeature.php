<?php

namespace App\Modules\SaaS\Models;

use Illuminate\Database\Eloquent\Model;

class SubscriptionFeature extends Model
{
    protected $fillable = ['subscription_plan_id', 'feature_key', 'limit_value', 'value_type'];
}
