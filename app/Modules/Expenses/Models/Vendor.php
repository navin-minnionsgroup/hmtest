<?php

namespace App\Modules\Expenses\Models;

use App\Modules\Core\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

class Vendor extends BaseModel
{
    use SoftDeletes;

    protected $fillable = ['tenant_id', 'property_id', 'name', 'contact_person', 'phone', 'email', 'gstin', 'notes', 'is_active'];
}
