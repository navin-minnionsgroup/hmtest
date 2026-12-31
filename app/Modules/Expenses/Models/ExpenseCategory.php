<?php

namespace App\Modules\Expenses\Models;

use App\Modules\Core\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

class ExpenseCategory extends BaseModel
{
    use SoftDeletes;

    protected $fillable = ['tenant_id', 'name', 'is_active'];
}
