<?php

namespace App\Modules\Guests\Models;

use App\Modules\Core\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

class Guest extends BaseModel
{
    use SoftDeletes;

    protected $fillable = [
        'tenant_id', 'property_id', 'first_name', 'last_name', 'mobile', 'email', 'address_line1',
        'city', 'state', 'country', 'nationality', 'date_of_birth', 'preferences', 'notes',
        'corporate_affiliation', 'gstin', 'guest_type', 'is_blacklisted', 'blacklist_reason', 'marketing_consent',
    ];

    protected function casts(): array
    {
        return ['is_blacklisted' => 'boolean', 'marketing_consent' => 'boolean'];
    }

    public function reservations()
    {
        return $this->hasMany(\App\Modules\Reservations\Models\Reservation::class);
    }

    public function communications()
    {
        return $this->hasMany(GuestCommunication::class)->latest();
    }

    public function getFullNameAttribute(): string
    {
        return trim($this->first_name.' '.$this->last_name);
    }

    public static function findOrCreateForReservation(int $tenantId, ?int $propertyId, array $data): self
    {
        $first = $data['first_name'] ?? null;
        if (! $first && ! empty($data['guest_id'])) {
            return self::withoutGlobalScopes()->findOrFail($data['guest_id']);
        }
        // De-dupe by mobile (preferred) or email within the tenant.
        $existing = null;
        if (! empty($data['mobile'])) {
            $existing = self::withoutGlobalScopes()->where('tenant_id', $tenantId)->where('mobile', $data['mobile'])->first();
        }
        if (! $existing && ! empty($data['email'])) {
            $existing = self::withoutGlobalScopes()->where('tenant_id', $tenantId)->where('email', $data['email'])->first();
        }
        if ($existing) {
            return $existing;
        }

        return self::withoutGlobalScopes()->create([
            'tenant_id' => $tenantId, 'property_id' => $propertyId,
            'first_name' => $first, 'last_name' => $data['last_name'] ?? null,
            'mobile' => $data['mobile'] ?? null, 'email' => $data['email'] ?? null,
            'city' => $data['city'] ?? null, 'state' => $data['state'] ?? null, 'country' => $data['country'] ?? 'India',
        ]);
    }
}
