<?php

namespace App\Modules\SaaS\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Subscription extends Model
{
    use SoftDeletes;

    protected $fillable = ['tenant_id', 'subscription_plan_id', 'status', 'starts_at', 'ends_at', 'trial_ends_at', 'price_snapshot'];
}
