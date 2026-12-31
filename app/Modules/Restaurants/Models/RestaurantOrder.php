<?php

namespace App\Modules\Restaurants\Models;

use App\Modules\Billing\Models\Folio;
use App\Modules\Core\Models\BaseModel;
use App\Modules\Reservations\Models\Reservation;
use Illuminate\Database\Eloquent\SoftDeletes;

class RestaurantOrder extends BaseModel
{
    use SoftDeletes;

    public bool $propertyScoped = true;

    public const STATUSES = ['pending', 'preparing', 'served', 'billed', 'cancelled'];

    protected $fillable = [
        'tenant_id', 'property_id', 'outlet_id', 'restaurant_table_id', 'reservation_id', 'folio_id',
        'order_number', 'order_type', 'status', 'payment_status', 'customer_name', 'subtotal',
        'tax_amount', 'discount_amount', 'total_amount', 'payment_method', 'notes', 'created_by',
    ];

    public function items()
    {
        return $this->hasMany(RestaurantOrderItem::class);
    }

    public function outlet()
    {
        return $this->belongsTo(Outlet::class, 'outlet_id');
    }

    public function table()
    {
        return $this->belongsTo(RestaurantTable::class, 'restaurant_table_id');
    }

    public function reservation()
    {
        return $this->belongsTo(Reservation::class);
    }

    public function folio()
    {
        return $this->belongsTo(Folio::class);
    }
}
