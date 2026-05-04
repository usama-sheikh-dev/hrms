<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Trade;

class TradesTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $trades = [
            ['trade_name' => 'Electrician', 'code' => 'ELC-101', 'sector' => 'Electrical'],
            ['trade_name' => 'Plumber', 'code' => 'PLB-102', 'sector' => 'Construction'],
            ['trade_name' => 'Carpenter', 'code' => 'CRP-103', 'sector' => 'Construction'],
            ['trade_name' => 'Welder', 'code' => 'WLD-104', 'sector' => 'Mechanical'],
            ['trade_name' => 'HVAC Technician', 'code' => 'HVAC-105', 'sector' => 'Mechanical'],
            ['trade_name' => 'Auto Mechanic', 'code' => 'AUTO-106', 'sector' => 'Automotive'],
            ['trade_name' => 'Computer Operator', 'code' => 'CMP-107', 'sector' => 'IT'],
        ];

        foreach ($trades as $trade) {
            Trade::updateOrCreate(
                ['trade_name' => $trade['trade_name']],
                $trade
            );
        }
    }
}
