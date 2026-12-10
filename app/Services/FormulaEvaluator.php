<?php

namespace App\Services;

use InvalidArgumentException;

/** A small arithmetic parser. Formula strings are tokenized and evaluated; never executed as code. */
class FormulaEvaluator
{
    public function validate(string $expression): void
    {
        $this->evaluate($expression, ['Length' => 1, 'Width' => 1, 'Height' => 1]);
    }

    public function evaluate(string $expression, array $dimensions): float
    {
        preg_match_all('/\s*(Length|Width|Height|(?:\d+(?:\.\d*)?|\.\d+)|[()+\-*\/])\s*/i', $expression, $matches);
        $tokens = $matches[1];
        $remainder = preg_replace('/\s*(Length|Width|Height|(?:\d+(?:\.\d*)?|\.\d+)|[()+\-*\/])\s*/i', '', $expression);
        if ($expression === '' || trim((string) $remainder) !== '' || !$tokens) {
            throw new InvalidArgumentException('Use only Length, Width, Height, numbers, and + - * / ( ).');
        }
        $i = 0;
        $parseExpression = null;
        $parseFactor = null;
        $parseFactor = function () use (&$i, $tokens, &$parseExpression, &$parseFactor, $dimensions): float {
            if (!isset($tokens[$i])) throw new InvalidArgumentException('Formula is incomplete.');
            $token = $tokens[$i++];
            if ($token === '+') return $parseFactor();
            if ($token === '-') return -$parseFactor();
            if ($token === '(') {
                $value = $parseExpression();
                if (($tokens[$i] ?? null) !== ')') throw new InvalidArgumentException('Check the formula parentheses.');
                $i++;
                return $value;
            }
            if (is_numeric($token)) return (float) $token;
            $name = ucfirst(strtolower($token));
            if (in_array($name, ['Length', 'Width', 'Height'], true)) {
                if (!isset($dimensions[$name]) || !is_numeric($dimensions[$name])) throw new InvalidArgumentException("Enter a value for {$name}.");
                return (float) $dimensions[$name];
            }
            throw new InvalidArgumentException('Formula is incomplete.');
        };
        $parseTerm = function () use (&$i, $tokens, $parseFactor): float {
            $value = $parseFactor();
            while (in_array($tokens[$i] ?? null, ['*', '/'], true)) {
                $op = $tokens[$i++]; $rhs = $parseFactor();
                if ($op === '/' && abs($rhs) < PHP_FLOAT_EPSILON) throw new InvalidArgumentException('Formula divides by zero.');
                $value = $op === '*' ? $value * $rhs : $value / $rhs;
            }
            return $value;
        };
        $parseExpression = function () use (&$i, $tokens, $parseTerm): float {
            $value = $parseTerm();
            while (in_array($tokens[$i] ?? null, ['+', '-'], true)) {
                $op = $tokens[$i++]; $rhs = $parseTerm();
                $value = $op === '+' ? $value + $rhs : $value - $rhs;
            }
            return $value;
        };
        $result = $parseExpression();
        if ($i !== count($tokens)) throw new InvalidArgumentException('Check the formula operators and parentheses.');
        if (!is_finite($result)) throw new InvalidArgumentException('Formula result is outside the supported range.');
        return $result;
    }
}
