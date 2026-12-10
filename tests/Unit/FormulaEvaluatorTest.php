<?php

namespace Tests\Unit;

use App\Services\FormulaEvaluator;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class FormulaEvaluatorTest extends TestCase
{
    public function test_evaluates_dimensions_and_operator_precedence(): void
    {
        $evaluator = new FormulaEvaluator();
        $this->assertSame(60.0, $evaluator->evaluate('(Length + Height) / 2', ['Length' => 100, 'Width' => 50, 'Height' => 20]));
        $this->assertSame(140.0, $evaluator->evaluate('(Width + Height) * 2', ['Length' => 100, 'Width' => 50, 'Height' => 20]));
    }

    public function test_rejects_incomplete_unsafe_and_divide_by_zero_expressions(): void
    {
        $evaluator = new FormulaEvaluator();
        foreach (['Length +', '(Width * 2', 'Length / (Height - 20)', 'system(1)'] as $expression) {
            try {
                $evaluator->evaluate($expression, ['Length' => 100, 'Width' => 50, 'Height' => 20]);
                $this->fail("Expected {$expression} to be rejected.");
            } catch (InvalidArgumentException) {
                $this->assertTrue(true);
            }
        }
    }
}
