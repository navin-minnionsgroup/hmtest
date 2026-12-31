<?php

namespace App\Modules\SaaS\Models;

use App\Models\User;
use App\Modules\Properties\Models\HotelProperty;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Tenant extends Model
{
    use SoftDeletes;

    protected $fillable = ['code', 'name', 'legal_name', 'email', 'phone', 'timezone', 'status', 'trial_ends_at'];

    protected function casts(): array
    {
        return ['trial_ends_at' => 'datetime'];
    }

    public function properties()
    {
        return $this->hasMany(HotelProperty::class);
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function subscriptions()
    {
        return $this->hasMany(Subscription::class);
    }

    public function activeSubscription()
    {
        return $this->hasOne(Subscription::class)->whereIn('status', ['active', 'trial'])->latestOfMany('starts_at');
    }

    public function setting()
    {
        return $this->hasOne(TenantSetting::class);
    }
}
