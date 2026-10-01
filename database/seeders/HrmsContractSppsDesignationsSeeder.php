<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * @deprecated Use HrmsShortTermDesignationsSeeder.
 */
class HrmsContractSppsDesignationsSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(HrmsShortTermDesignationsSeeder::class);
    }
}
