<?php

declare(strict_types=1);

namespace App\Services;

class PayrollCalculator
{
    /**
     * Confirmed Mali rates (INPS/AMO) from user.
     * ITS is intentionally not calculated until a validated barème is provided.
     */
    public static function defaultConfig(): array
    {
        return [
            'base' => 'gross', // gross salary base
            'cap_xof' => null, // no cap
            'rounding' => 'round', // integer XOF
            'employee' => [
                'inps_retraite' => 0.036,
                'amo' => 0.0306,
            ],
            'employer' => [
                'inps_retraite' => 0.034,
                'inps_invalidite_survivants' => 0.02,
                'amo' => 0.035,
                'prestations_familiales' => 0.08,
                'anpe' => 0.01,
                // ATMP varies by activity branch (1% to 4%). Default 1%, must be confirmed.
                'atmp' => 0.01,
            ],
            'its' => [
                'enabled' => true,
                // Annual progressive brackets (FCFA). Applied on annualized taxable base, then divided by 12.
                'annual_brackets' => [
                    ['up_to' => 330000, 'rate' => 0.0],
                    ['up_to' => 578400, 'rate' => 0.05],
                    ['up_to' => 1176400, 'rate' => 0.12],
                    ['up_to' => 1789733, 'rate' => 0.18],
                    ['up_to' => 2384195, 'rate' => 0.26],
                    ['up_to' => 3494130, 'rate' => 0.31],
                    ['up_to' => null, 'rate' => 0.37],
                ],
                // Assumption: taxable base = gross - employee social contributions (INPS/AMO). Confirm if different.
                'taxable_base' => 'gross_minus_employee_contributions',
            ],
        ];
    }

    public static function calculate(int $grossXof, ?array $config = null): array
    {
        $config = array_replace_recursive(self::defaultConfig(), $config ?? []);
        $base = max(0, $grossXof);
        $cap = $config['cap_xof'] ?? null;
        $baseForContrib = $cap ? min($base, (int) $cap) : $base;

        $employeeLines = [];
        $employeeTotal = 0;
        foreach (($config['employee'] ?? []) as $key => $rate) {
            $amount = self::roundAmount($baseForContrib * (float) $rate, $config['rounding'] ?? 'round');
            $employeeLines[] = [
                'key' => $key,
                'label' => $key,
                'rate' => (float) $rate,
                'base_xof' => $baseForContrib,
                'amount_xof' => $amount,
                'type' => 'deduction',
                'side' => 'employee',
            ];
            $employeeTotal += $amount;
        }

        $itsConfigured = (bool) ($config['its']['enabled'] ?? false);
        $itsAmount = 0;
        $itsLine = ['key' => 'its', 'label' => 'ITS (non configuré)', 'amount_xof' => 0, 'type' => 'info', 'side' => 'employee'];
        if ($itsConfigured) {
            $taxableMonthly = $base;
            if (($config['its']['taxable_base'] ?? 'gross') === 'gross_minus_employee_contributions') {
                $taxableMonthly = max(0, $base - $employeeTotal);
            }
            $annualTaxable = $taxableMonthly * 12;
            $annualTax = self::computeAnnualIts($annualTaxable, $config['its']['annual_brackets'] ?? []);
            $itsAmount = self::roundAmount($annualTax / 12, $config['rounding'] ?? 'round');
            $itsLine = [
                'key' => 'its',
                'label' => 'ITS',
                'rate' => null,
                'base_xof' => $taxableMonthly,
                'amount_xof' => $itsAmount,
                'type' => 'deduction',
                'side' => 'employee',
            ];
        }

        $employerLines = [];
        $employerTotal = 0;
        foreach (($config['employer'] ?? []) as $key => $rate) {
            $amount = self::roundAmount($baseForContrib * (float) $rate, $config['rounding'] ?? 'round');
            $employerLines[] = [
                'key' => $key,
                'label' => $key,
                'rate' => (float) $rate,
                'base_xof' => $baseForContrib,
                'amount_xof' => $amount,
                'type' => 'contribution',
                'side' => 'employer',
            ];
            $employerTotal += $amount;
        }

        $deductions = $employeeTotal + $itsAmount;
        $net = max(0, $base - $deductions);

        return [
            'gross_xof' => $base,
            'base_xof' => $baseForContrib,
            'deductions_xof' => $deductions,
            'net_xof' => $net,
            'employer_contributions_xof' => $employerTotal,
            'its_configured' => $itsConfigured,
            'its_xof' => $itsAmount,
            'lines' => array_merge(
                [['key' => 'base_salary', 'label' => 'Salaire de base', 'amount_xof' => $base, 'type' => 'earning', 'side' => 'employee']],
                $employeeLines,
                [$itsLine],
                $employerLines,
            ),
        ];
    }

    private static function computeAnnualIts(float $annualTaxable, array $brackets): float
    {
        $tax = 0.0;
        $previousLimit = 0.0;

        foreach ($brackets as $bracket) {
            $limit = array_key_exists('up_to', $bracket) ? $bracket['up_to'] : null;
            $rate = (float) ($bracket['rate'] ?? 0);

            if ($annualTaxable <= $previousLimit) {
                break;
            }

            $upper = $limit === null ? $annualTaxable : min($annualTaxable, (float) $limit);
            $slice = max(0.0, $upper - $previousLimit);
            if ($slice > 0) {
                $tax += $slice * $rate;
            }

            if ($limit === null || $annualTaxable <= (float) $limit) {
                break;
            }

            $previousLimit = (float) $limit;
        }

        return max(0.0, $tax);
    }

    private static function roundAmount(float $amount, string $mode): int
    {
        return match ($mode) {
            'ceil' => (int) ceil($amount),
            'floor' => (int) floor($amount),
            default => (int) round($amount),
        };
    }
}
