<?php

declare(strict_types=1);

use App\Domain\Money;

require_once __DIR__ . '/../src/Domain/Money.php';

$passed = 0;
$failed = 0;

function test(string $name, callable $callback): void
{
    global $passed, $failed;

    try {
        $callback();

        $passed++;

        echo "[PASS] {$name}\n";

    } catch (Throwable $exception) {
        $failed++;

        echo "[FAIL] {$name}: "
            . $exception->getMessage()
            . "\n";
    }
}

function assertSameValue(
    mixed $expected,
    mixed $actual
): void {
    if ($expected !== $actual) {
        throw new RuntimeException(
            'Expected '
            . var_export($expected, true)
            . ', received '
            . var_export($actual, true)
        );
    }
}

function assertInvalidAmount(callable $callback): void
{
    try {
        $callback();

    } catch (InvalidArgumentException $exception) {
        return;
    }

    throw new RuntimeException(
        'Expected InvalidArgumentException.'
    );
}


// 1. Whole monetary amount.

test('Whole amount conversion', function (): void {
    assertSameValue(
        10000,
        Money::toMinorUnits('100')
    );
});


// 2. Decimal monetary amount.

test('Decimal amount conversion', function (): void {
    assertSameValue(
        1050,
        Money::toMinorUnits('10.50')
    );
});


// 3. Single decimal digit.

test('Single decimal digit', function (): void {
    assertSameValue(
        1050,
        Money::toMinorUnits('10.5')
    );
});


// 4. Minimum positive monetary amount.

test('Minimum monetary unit', function (): void {
    assertSameValue(
        1,
        Money::toMinorUnits('0.01')
    );
});


// 5. Zero amount conversion.

test('Zero amount conversion', function (): void {
    assertSameValue(
        0,
        Money::toMinorUnits('0.00')
    );
});


// 6. Integer to decimal conversion.

test('Decimal formatting', function (): void {
    assertSameValue(
        '1200.00',
        Money::toDecimal(120000)
    );
});


// 7. Outstanding balance calculation.

test('Outstanding balance', function (): void {
    $total = Money::toMinorUnits('3000.00');
    $paid = Money::toMinorUnits('1800.00');

    assertSameValue(
        '1200.00',
        Money::toDecimal($total - $paid)
    );
});


// 8. Exact decimal addition.

test('Exact decimal addition', function (): void {
    $first = Money::toMinorUnits('0.10');
    $second = Money::toMinorUnits('0.20');

    assertSameValue(
        '0.30',
        Money::toDecimal($first + $second)
    );
});


// 9. Reject negative amounts.

test('Reject negative amount', function (): void {
    assertInvalidAmount(
        fn() => Money::toMinorUnits('-100.00')
    );
});


// 10. Reject excessive decimal precision.

test('Reject excessive precision', function (): void {
    assertInvalidAmount(
        fn() => Money::toMinorUnits('10.123')
    );
});


// 11. Reject invalid input.

test('Reject non-numeric input', function (): void {
    assertInvalidAmount(
        fn() => Money::toMinorUnits('abc')
    );
});


// 12. Maximum supported amount.

test('Maximum supported amount', function (): void {
    assertSameValue(
        999999999999,
        Money::toMinorUnits('9999999999.99')
    );
});


// 13. Reject amounts outside the supported range.

test('Reject amount overflow', function (): void {
    assertInvalidAmount(
        fn() => Money::toMinorUnits('10000000000.00')
    );
});


// 14. Reject negative minor units.

test('Reject negative minor units', function (): void {
    assertInvalidAmount(
        fn() => Money::toDecimal(-100)
    );
});


// Test summary.

echo "\n";
echo "Passed: {$passed}\n";
echo "Failed: {$failed}\n";

exit($failed > 0 ? 1 : 0);