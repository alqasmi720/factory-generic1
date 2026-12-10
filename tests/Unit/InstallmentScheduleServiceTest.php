<?php

namespace Tests\Unit;

use App\Services\InstallmentScheduleService;
use PHPUnit\Framework\TestCase;

class InstallmentScheduleServiceTest extends TestCase
{
    public function test_monthly_schedule_clamps_dates_and_absorbs_rounding_in_last_payment(): void
    {
        $result = (new InstallmentScheduleService())->build('100.00', [
            'duration' => 3, 'additional_charge_percent' => 30, 'down_payment_percent' => 27,
            'frequency' => 'monthly', 'first_due_rule' => 'after_one_period',
        ], '2027-01-31');

        self::assertSame('130.00', $result['total_payable']);
        self::assertSame('35.10', $result['down_payment']);
        self::assertSame('2027-02-28', $result['schedule'][1]['due_date']);
        self::assertSame('2027-03-28', $result['schedule'][2]['due_date']);
        self::assertSame('31.64', $result['schedule'][3]['amount']);
        self::assertSame('130.00', array_reduce($result['schedule'], fn ($sum, $row) => bcadd($sum, $row['amount'], 2), '0.00'));
    }

    public function test_weekly_and_custom_distribution_are_supported(): void
    {
        $result = (new InstallmentScheduleService())->build('90.00', [
            'duration' => 2, 'additional_charge_percent' => 0, 'down_payment_percent' => 0,
            'frequency' => 'weekly', 'first_due_rule' => 'from_order', 'custom_distribution' => [25, 75],
        ], '2027-03-01');

        self::assertSame('22.50', $result['schedule'][1]['amount']);
        self::assertSame('67.50', $result['schedule'][2]['amount']);
        self::assertSame('2027-03-08', $result['schedule'][2]['due_date']);
    }

    public function test_payments_are_applied_oldest_first_and_can_be_partial(): void
    {
        $schedule = [
            ['due_date' => '2027-01-01', 'amount' => '25.00'],
            ['due_date' => '2027-02-01', 'amount' => '25.00'],
        ];
        $result = (new InstallmentScheduleService())->applyPayments($schedule, '30.00', '2027-02-05');
        self::assertSame('paid', $result[0]['status']);
        self::assertSame('5.00', $result[1]['paid']);
        self::assertSame('partly', $result[1]['status']);
    }

    public function test_fixed_and_percentage_down_payments_and_zero_charge(): void
    {
        $plan = [
            'duration' => 2, 'additional_charge_percent' => 0,
            'down_payment_percent' => 25, 'frequency' => 'monthly',
            'first_due_rule' => 'from_order',
        ];
        $fixed = (new InstallmentScheduleService())->build('100.00', $plan, '2027-01-01', [
            'down_payment_amount' => '30.00',
        ]);
        self::assertSame('30.00', $fixed['down_payment']);
        self::assertSame('100.00', $fixed['total_payable']);
        self::assertSame('35.00', $fixed['schedule'][1]['amount']);
        self::assertSame('35.00', $fixed['schedule'][2]['amount']);

        $percent = (new InstallmentScheduleService())->build('100.00', $plan, '2027-01-01');
        self::assertSame('25.00', $percent['down_payment']);
    }

    public function test_every_n_days_uses_fixed_intervals(): void
    {
        $result = (new InstallmentScheduleService())->build('100.00', [
            'duration' => 3, 'additional_charge_percent' => 0, 'down_payment_percent' => 0,
            'frequency' => 'days', 'interval_days' => 10, 'first_due_rule' => 'from_order',
        ], '2027-01-01');
        self::assertSame('2027-01-11', $result['schedule'][2]['due_date']);
        self::assertSame('2027-01-21', $result['schedule'][3]['due_date']);
    }

    public function test_payment_application_handles_exact_over_and_early_payment(): void
    {
        $schedule = [
            ['due_date' => '2027-02-01', 'amount' => '25.00'],
            ['due_date' => '2027-03-01', 'amount' => '25.00'],
        ];
        $exact = (new InstallmentScheduleService())->applyPayments($schedule, '50.00', '2027-01-15');
        self::assertSame('paid', $exact[0]['status']);
        self::assertSame('paid', $exact[1]['status']);

        $over = (new InstallmentScheduleService())->applyPayments($schedule, '80.00', '2027-01-15');
        self::assertSame('0.00', $over[1]['remaining']);

        $early = (new InstallmentScheduleService())->applyPayments($schedule, '10.00', '2027-01-15');
        self::assertSame('partly', $early[0]['status']);
        self::assertSame('10.00', $early[0]['paid']);
    }
}
