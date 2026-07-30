<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Shared FY budget balance calculator used by House Requisition and Medical Reimbursement.
 *
 * Balance = Budget allocated + Reappropriation − Expenditure
 */
final class HrmsBudgetCalculator
{
    public static function balance(mixed $allocated, mixed $reappropriation, mixed $expenditure): float
    {
        return round(
            self::toFloat($allocated) + self::toFloat($reappropriation) - self::toFloat($expenditure),
            2
        );
    }

    public static function formatAmount(mixed $amount): string
    {
        return number_format(self::toFloat($amount), 2);
    }

    /**
     * @param  array{budgetAllocated?: mixed, reappropriation?: mixed, expenditure?: mixed}  $input
     * @return array{budgetAllocated: string, reappropriation: string, expenditure: string, balance: string, balanceRaw: float}
     */
    public static function compute(array $input): array
    {
        $allocated = self::toFloat($input['budgetAllocated'] ?? 0);
        $reappropriation = self::toFloat($input['reappropriation'] ?? 0);
        $expenditure = self::toFloat($input['expenditure'] ?? 0);
        $balance = self::balance($allocated, $reappropriation, $expenditure);

        return [
            'budgetAllocated' => self::formatAmount($allocated),
            'reappropriation' => self::formatAmount($reappropriation),
            'expenditure' => self::formatAmount($expenditure),
            'balance' => self::formatAmount($balance),
            'balanceRaw' => $balance,
        ];
    }

    public static function toFloat(mixed $value): float
    {
        if ($value === null || $value === '') {
            return 0.0;
        }

        if (is_string($value)) {
            $value = str_replace([',', ' '], '', $value);
        }

        return is_numeric($value) ? (float) $value : 0.0;
    }
}
