<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class DimensionFormulaService
{
    public function __construct(private FormulaEvaluator $evaluator) {}

    public function active(): array
    {
        return DB::table('dimension_formulas')->where('active', true)->get()->keyBy('kind')->all();
    }

    public function calculate(?float $length, ?float $width, ?float $height): array
    {
        $dimensions = ['Length' => $length, 'Width' => $width, 'Height' => $height];
        $result = [];
        foreach (['nali', 'kat'] as $kind) {
            $formula = DB::table('dimension_formulas')->where('kind', $kind)->where('active', true)->first();
            $result[$kind] = null;
            if (!$formula) continue;
            if ($length === null || $width === null || $height === null) {
                throw new InvalidArgumentException('Enter Length, Width, and Height to calculate '.ucfirst($kind).'.');
            }
            try {
                $result[$kind] = $this->evaluator->evaluate($formula->expression, $dimensions);
            } catch (InvalidArgumentException $e) {
                throw new InvalidArgumentException(ucfirst($kind).' formula cannot calculate these dimensions: '.$e->getMessage());
            }
        }
        return $result;
    }
}
