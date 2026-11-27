<?php

namespace Database\Seeders;

use App\Models\RestaurantProfile;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        RestaurantProfile::current();
        $this->call(PaymentMethodSeeder::class);
        $this->call(KitchenStationSeeder::class);
        $this->call(DemoDiningSeeder::class);
    }
}
