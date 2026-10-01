<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * @deprecated Use HrmsContractProjectDesignationsSeeder.
 */
class HrmsContractPsdpDesignationsSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(HrmsContractProjectDesignationsSeeder::class);
    }
}
