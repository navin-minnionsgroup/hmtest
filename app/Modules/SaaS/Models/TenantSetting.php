<?php

namespace App\Modules\SaaS\Models;

use Illuminate\Database\Eloquent\Model;

class TenantSetting extends Model
{
    protected $fillable = ['tenant_id', 'settings'];

    protected function casts(): array
    {
        return ['settings' => 'array'];
    }
}
