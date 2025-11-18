<?php

namespace Database\Seeders;

use App\Models\Service;
use Illuminate\Database\Seeder;

class ServiceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Service::insert([
            ['name' => 'b2b', 'display_name' => 'آکاموند بیزینس'],
            ['name' => 'b2c', 'display_name' => 'آکاموند شاپ'],
            ['name' => 'pay', 'display_name' => 'آکاموند پی']
        ]);
    }
}
