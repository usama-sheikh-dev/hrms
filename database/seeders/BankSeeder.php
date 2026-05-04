<?php

namespace Database\Seeders;

use App\Models\Bank;
use Illuminate\Database\Seeder;

class BankSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $banks = [
            ['bankId' => 1, 'bankName' => 'Allied Bank Limited (ABL)'],
            ['bankId' => 2, 'bankName' => 'Habib Bank Limited (HBL)'],
            ['bankId' => 3, 'bankName' => 'MCB Bank Limited'],
            ['bankId' => 4, 'bankName' => 'United Bank Limited (UBL)'],
            ['bankId' => 5, 'bankName' => 'National Bank of Pakistan (NBP)'],
            ['bankId' => 6, 'bankName' => 'Bank Alfalah Limited'],
        ];

        $timestamp = '2025-12-11 17:42:06';
        foreach ($banks as $row) {
            $bank = Bank::updateOrCreate(
                ['bankId' => $row['bankId']],
                ['bankName' => $row['bankName']]
            );
            $bank->createdAt = $timestamp;
            $bank->updatedAt = $timestamp;
            $bank->timestamps = false;
            $bank->save();
            $bank->timestamps = true;
        }
    }
}

