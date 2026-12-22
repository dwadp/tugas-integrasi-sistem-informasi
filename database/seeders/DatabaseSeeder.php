<?php

namespace Database\Seeders;

use App\Models\MembershipPlan;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        MembershipPlan::firstOrCreate(['nama' => 'Basic'], ['harga' => 10000, 'durasi_hari' => 30]);
        MembershipPlan::firstOrCreate(['nama' => 'Premium'], ['harga' => 20000, 'durasi_hari' => 30]);
    }
}
