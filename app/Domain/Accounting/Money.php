<?php

namespace App\Domain\Accounting;

use InvalidArgumentException;

/**
 * Exact integer-centavo monetary value object (no floating-point arithmetic).
 */
final class Money
{
    private function __construct(
        private readonly int $centavos,
    ) {}

    public static function zero(): self
    {
        return new self(0);
    }

    public static function fromCentavos(int $centavos): self
    {
        return new self($centavos);
    }

    public static function fromDecimal(string|int|float $amount): self
    {
        $raw = trim((string) $amount);
        if ($raw === '' || ! preg_match('/^-?\d+(?:\.\d+)?$/', $raw)) {
            throw new InvalidArgumentException("Invalid monetary amount: [{$raw}]");
        }

        $negative = str_starts_with($raw, '-');
        if ($negative) {
            $raw = substr($raw, 1);
        }

        [$whole, $frac] = array_pad(explode('.', $raw, 2), 2, '0');
        $fracPadded = str_pad(substr($frac, 0, 2), 2, '0');
        $centavos = ((int) $whole * 100) + (int) $fracPadded;

        if (strlen($frac) > 2 && (int) $frac[2] >= 5) {
            $centavos++;
        }

        return new self($negative ? -$centavos : $centavos);
    }

    public function centavos(): int
    {
        return $this->centavos;
    }

    public function add(self $other): self
    {
        return new self($this->centavos + $other->centavos);
    }

    public function subtract(self $other): self
    {
        return new self($this->centavos - $other->centavos);
    }

    public function isZero(): bool
    {
        return $this->centavos === 0;
    }

    public function isPositive(): bool
    {
        return $this->centavos > 0;
    }

    public function isNegative(): bool
    {
        return $this->centavos < 0;
    }

    public function equals(self $other): bool
    {
        return $this->centavos === $other->centavos;
    }

    public function toDecimal(): string
    {
        $abs = abs($this->centavos);
        $whole = intdiv($abs, 100);
        $rem = $abs % 100;
        $sign = $this->centavos < 0 ? '-' : '';

        return sprintf('%s%d.%02d', $sign, $whole, $rem);
    }
}
