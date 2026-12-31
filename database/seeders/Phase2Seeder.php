<?php

namespace Database\Seeders;

use App\Modules\Reservations\Models\Reservation;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class Phase2Seeder extends Seeder
{
    public function run(): void
    {
        foreach (Reservation::SOURCES as $code => $name) {
            DB::table('reservation_sources')->updateOrInsert(
                ['code' => $code],
                ['name' => $name, 'is_ota' => in_array($code, ['booking_com', 'expedia', 'airbnb', 'other_ota'], true), 'is_active' => true, 'updated_at' => now(), 'created_at' => now()]
            );
        }
    }
}
