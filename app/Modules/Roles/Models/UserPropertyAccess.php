<?php

namespace App\Modules\Roles\Models;

use Illuminate\Database\Eloquent\Model;

class UserPropertyAccess extends Model
{
    protected $table = 'user_property_access';

    protected $fillable = ['user_id', 'tenant_id', 'property_id', 'role_id'];
}
