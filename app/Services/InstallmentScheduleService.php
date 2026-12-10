<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use InvalidArgumentException;

class InstallmentScheduleService
{
    public function scheduleForOrder(int $orderId, ?string $asOf = null): array
    {
        $paid = \Illuminate\Support\Facades\DB::table('customer_payment_allocations as a')
            ->join('customer_payments as p', 'p.id', '=', 'a.customer_payment_id')
            ->where('a.order_id', $orderId)
            ->whereNull('p.voided_at')
            ->sum('a.amount');
        $schedule = \Illuminate\Support\Facades\DB::table('order_installment_schedules')
            ->where('order_id', $orderId)
            ->orderBy('due_date')
            ->orderBy('number')
            ->get()
            ->map(fn ($row) => (array) $row)
            ->all();
        return $this->applyPayments($schedule, (string) $paid, $asOf);
    }

    /** Allocate order payments to due rows from the earliest due date forward. */
    public function applyPayments(array $schedule, string|int|float $paidTotal, ?string $asOf = null): array
    {
        $remainingPaid = number_format((float) $paidTotal, 2, '.', '');
        $asOf = $asOf ?: now()->toDateString();
        foreach ($schedule as &$row) {
            $applied = bccomp($remainingPaid, (string) $row['amount'], 2) >= 0 ? (string) $row['amount'] : $remainingPaid;
            $remainingPaid = bcsub($remainingPaid, $applied, 2);
            $row['paid'] = $applied;
            $row['remaining'] = bcsub((string) $row['amount'], $applied, 2);
            $row['status'] = bccomp($row['remaining'], '0.00', 2) === 0
                ? 'paid'
                : (bccomp($applied, '0.00', 2) > 0 ? 'partly' : ($row['due_date'] < $asOf ? 'overdue' : 'pending'));
        }
        unset($row);
        return $schedule;
    }

    /** Generate a currency-safe schedule. Charge is assessed once against the original order total. */
    public function build(string|int|float $orderTotal, array $plan, string $orderDate, array $overrides = []): array
    {
        $total = number_format((float) $orderTotal, 2, '.', '');
        $duration = (int) ($overrides['duration'] ?? $plan['duration']);
        $chargePercent = (float) ($plan['additional_charge_percent'] ?? 0);
        $downPercent = (float) ($overrides['down_payment_percent'] ?? $plan['down_payment_percent'] ?? 0);
        if ($duration < 1 || $duration > 120 || $chargePercent < 0 || $downPercent < 0 || $downPercent > 100) {
            throw new InvalidArgumentException('Installment plan terms are outside the allowed range.');
        }

        $charge = bcdiv(bcmul($total, (string) $chargePercent, 6), '100', 2);
        $payable = bcadd($total, $charge, 2);
        $down = array_key_exists('down_payment_amount', $overrides)
            ? number_format((float) $overrides['down_payment_amount'], 2, '.', '')
            : bcdiv(bcmul($payable, (string) $downPercent, 6), '100', 2);
        if (bccomp($down, $payable, 2) > 0 || bccomp($down, '0.00', 2) < 0) {
            throw new InvalidArgumentException('Down payment must be between zero and the payable total.');
        }
        $remaining = bcsub($payable, $down, 2);

        $distribution = $plan['custom_distribution'] ?? null;
        if (is_string($distribution)) $distribution = json_decode($distribution, true);
        if ($distribution) {
            if (count($distribution) !== $duration || abs(array_sum($distribution) - 100) > 0.0001) {
                throw new InvalidArgumentException('Custom installment percentages must add up to 100%.');
            }
        } else {
            $distribution = array_fill(0, $duration, 100 / $duration);
        }

        $schedule = [[
            'number' => 0,
            'type' => 'down_payment',
            'due_date' => CarbonImmutable::parse($orderDate)->toDateString(),
            'amount' => $down,
        ]];
        $date = CarbonImmutable::parse($orderDate);
        if (($plan['first_due_rule'] ?? 'from_order') === 'after_one_period') {
            $date = match ($plan['frequency'] ?? 'monthly') {
                'weekly' => $date->addWeek(),
                'days' => $date->addDays(max(1, (int) ($plan['interval_days'] ?? 30))),
                default => $date->addMonthNoOverflow(),
            };
        }
        $allocated = '0.00';
        for ($i = 0; $i < $duration; $i++) {
            $amount = $i === $duration - 1
                ? bcsub($remaining, $allocated, 2)
                : bcdiv(bcmul($remaining, (string) $distribution[$i], 6), '100', 2);
            $allocated = bcadd($allocated, $amount, 2);
            $schedule[] = [
                'number' => $i + 1,
                'type' => 'installment',
                'due_date' => $date->toDateString(),
                'amount' => $amount,
            ];
            $date = match ($plan['frequency'] ?? 'monthly') {
                'weekly' => $date->addWeek(),
                'days' => $date->addDays(max(1, (int) ($plan['interval_days'] ?? 30))),
                default => $date->addMonthNoOverflow(),
            };
        }

        return ['original_total' => $total, 'charge' => $charge, 'total_payable' => $payable, 'down_payment' => $down, 'schedule' => $schedule];
    }
}
