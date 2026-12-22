<?php

declare(strict_types=1);

namespace App\Modules\Formula\Services;

use App\Modules\Formula\Enums\FormulaFunction;
use App\Modules\Formula\Exceptions\InvalidFormulaExpression;

/**
 * Custom recursive-descent parser: expression text → JSON-serializable AST (Arch §7.2/§7.3).
 *
 * We ship our own (not mossadal/math-parser) because that lexer is limited to single-letter
 * identifiers, no commas, and no comparison operators — incompatible with snake_case field
 * names, `SUM(a, b)`, and `IF(x > y, …)`. AST node shapes (ERD §9):
 *
 *   num{value}                       · id{name}
 *   un{op, operand}                  · bin{op, left, right}
 *   cmp{op, left, right}             · fn{name, args}
 *
 * Precedence (low→high): comparison → additive → multiplicative → power (right-assoc) → unary
 * → primary. Any malformed input throws InvalidFormulaExpression.
 *
 * State (`$tokens`, `$pos`) is reset on each parse() call and fully consumed before returning,
 * so sequential reuse of a shared instance is safe.
 */
final class FormulaParser
{
    private const ADDITIVE = ['+', '-'];

    private const MULTIPLICATIVE = ['*', '/'];

    private const COMPARISON = ['>', '<', '>=', '<=', '==', '!='];

    /** @var list<array{type: string, value: string|int|float}> */
    private array $tokens = [];

    private int $pos = 0;

    /**
     * @return array<string, mixed>
     */
    public function parse(string $expression): array
    {
        $this->tokens = $this->tokenize($expression);
        $this->pos = 0;

        if ($this->tokens === []) {
            throw InvalidFormulaExpression::make('The formula is empty.');
        }

        $ast = $this->parseComparison();

        if ($this->pos < count($this->tokens)) {
            throw InvalidFormulaExpression::make('Unexpected trailing input in the formula.');
        }

        return $ast;
    }

    /**
     * Whitespace-skipping scanner. Recognizes numbers, identifiers, the arithmetic/power
     * operators, the six comparison operators, parentheses and commas; anything else is a
     * syntax error.
     *
     * @return list<array{type: string, value: string|int|float}>
     */
    private function tokenize(string $expression): array
    {
        $tokens = [];
        $length = strlen($expression);
        $i = 0;

        while ($i < $length) {
            $char = $expression[$i];

            if (ctype_space($char)) {
                $i++;

                continue;
            }

            if (ctype_digit($char) || ($char === '.' && $i + 1 < $length && ctype_digit($expression[$i + 1]))) {
                $tokens[] = $this->readNumber($expression, $i);

                continue;
            }

            if (ctype_alpha($char) || $char === '_') {
                $tokens[] = $this->readIdentifier($expression, $i);

                continue;
            }

            $two = substr($expression, $i, 2);
            if (in_array($two, ['>=', '<=', '==', '!='], true)) {
                $tokens[] = ['type' => 'cmp', 'value' => $two];
                $i += 2;

                continue;
            }

            if ($char === '>' || $char === '<') {
                $tokens[] = ['type' => 'cmp', 'value' => $char];
                $i++;

                continue;
            }

            if (in_array($char, ['+', '-', '*', '/', '^'], true)) {
                $tokens[] = ['type' => 'op', 'value' => $char];
                $i++;

                continue;
            }

            $simple = match ($char) {
                '(' => 'lparen',
                ')' => 'rparen',
                ',' => 'comma',
                default => null,
            };

            if ($simple === null) {
                throw InvalidFormulaExpression::make("Unexpected character \"{$char}\" in the formula.");
            }

            $tokens[] = ['type' => $simple, 'value' => $char];
            $i++;
        }

        return $tokens;
    }

    /**
     * @param-out int $i
     *
     * @return array{type: string, value: int|float}
     */
    private function readNumber(string $expression, int &$i): array
    {
        $start = $i;
        $length = strlen($expression);

        while ($i < $length && ctype_digit($expression[$i])) {
            $i++;
        }
        if ($i < $length && $expression[$i] === '.') {
            $i++;
            while ($i < $length && ctype_digit($expression[$i])) {
                $i++;
            }
        }

        $raw = substr($expression, $start, $i - $start);

        return ['type' => 'num', 'value' => str_contains($raw, '.') ? (float) $raw : (int) $raw];
    }

    /**
     * @param-out int $i
     *
     * @return array{type: string, value: string}
     */
    private function readIdentifier(string $expression, int &$i): array
    {
        $start = $i;
        $length = strlen($expression);

        while ($i < $length && (ctype_alnum($expression[$i]) || $expression[$i] === '_')) {
            $i++;
        }

        return ['type' => 'id', 'value' => substr($expression, $start, $i - $start)];
    }

    /**
     * @return array<string, mixed>
     */
    private function parseComparison(): array
    {
        $left = $this->parseAdditive();

        while ($this->matches('cmp', self::COMPARISON)) {
            $op = (string) $this->advance()['value'];
            $left = ['type' => 'cmp', 'op' => $op, 'left' => $left, 'right' => $this->parseAdditive()];
        }

        return $left;
    }

    /**
     * @return array<string, mixed>
     */
    private function parseAdditive(): array
    {
        $left = $this->parseMultiplicative();

        while ($this->matches('op', self::ADDITIVE)) {
            $op = (string) $this->advance()['value'];
            $left = ['type' => 'bin', 'op' => $op, 'left' => $left, 'right' => $this->parseMultiplicative()];
        }

        return $left;
    }

    /**
     * @return array<string, mixed>
     */
    private function parseMultiplicative(): array
    {
        $left = $this->parsePower();

        while ($this->matches('op', self::MULTIPLICATIVE)) {
            $op = (string) $this->advance()['value'];
            $left = ['type' => 'bin', 'op' => $op, 'left' => $left, 'right' => $this->parsePower()];
        }

        return $left;
    }

    /**
     * Power is right-associative: `2^3^2` parses as `2^(3^2)`.
     *
     * @return array<string, mixed>
     */
    private function parsePower(): array
    {
        $left = $this->parseUnary();

        if ($this->matches('op', ['^'])) {
            $this->advance();

            return ['type' => 'bin', 'op' => '^', 'left' => $left, 'right' => $this->parsePower()];
        }

        return $left;
    }

    /**
     * @return array<string, mixed>
     */
    private function parseUnary(): array
    {
        if ($this->matches('op', ['+', '-'])) {
            $op = (string) $this->advance()['value'];

            return ['type' => 'un', 'op' => $op, 'operand' => $this->parseUnary()];
        }

        return $this->parsePrimary();
    }

    /**
     * @return array<string, mixed>
     */
    private function parsePrimary(): array
    {
        $token = $this->peek();

        if ($token === null) {
            throw InvalidFormulaExpression::make('Unexpected end of the formula.');
        }

        if ($token['type'] === 'num') {
            $this->advance();

            return ['type' => 'num', 'value' => $token['value']];
        }

        if ($token['type'] === 'id') {
            $this->advance();
            $name = (string) $token['value'];

            return $this->matches('lparen')
                ? $this->parseFunctionCall($name)
                : ['type' => 'id', 'name' => $name];
        }

        if ($token['type'] === 'lparen') {
            $this->advance();
            $inner = $this->parseComparison();
            $this->expect('rparen', 'a closing parenthesis');

            return $inner;
        }

        throw InvalidFormulaExpression::make("Unexpected \"{$token['value']}\" in the formula.");
    }

    /**
     * An identifier followed by `(` is a function call. The name must be one of the six
     * supported functions and called with its exact arity (Arch §7.4).
     *
     * @return array<string, mixed>
     */
    private function parseFunctionCall(string $name): array
    {
        $function = FormulaFunction::tryFromName($name);

        if ($function === null) {
            throw InvalidFormulaExpression::make("Unknown function \"{$name}\".");
        }

        $this->expect('lparen', 'an opening parenthesis');

        $args = [];
        if (! $this->matches('rparen')) {
            $args[] = $this->parseComparison();
            while ($this->matches('comma')) {
                $this->advance();
                $args[] = $this->parseComparison();
            }
        }

        $this->expect('rparen', 'a closing parenthesis');

        if (count($args) !== $function->arity()) {
            throw InvalidFormulaExpression::make(
                "{$function->value}() expects {$function->arity()} argument(s), got ".count($args).'.'
            );
        }

        return ['type' => 'fn', 'name' => $function->value, 'args' => $args];
    }

    /**
     * Does the current token have this type (and, for operators, one of these values)?
     *
     * @param  list<string>  $values
     */
    private function matches(string $type, array $values = []): bool
    {
        $token = $this->peek();

        if ($token === null || $token['type'] !== $type) {
            return false;
        }

        return $values === [] || in_array($token['value'], $values, true);
    }

    /**
     * @return array{type: string, value: string|int|float}|null
     */
    private function peek(): ?array
    {
        return $this->tokens[$this->pos] ?? null;
    }

    /**
     * @return array{type: string, value: string|int|float}
     */
    private function advance(): array
    {
        return $this->tokens[$this->pos++];
    }

    private function expect(string $type, string $description): void
    {
        if (! $this->matches($type)) {
            throw InvalidFormulaExpression::make("Expected {$description}.");
        }

        $this->advance();
    }
}
