<?php
declare(strict_types=1);

namespace M2tValidation;

use PHPUnit\Framework\TestCase;

/** Explicit CI controls outside the default Magento unit test suites. */
final class OutcomeTest extends TestCase
{
    public function testIntentionalFailure(): void
    {
        self::assertSame(1, 2, 'Intentional failure for the M2T exit status check.');
    }

    public function testSkipped(): void
    {
        self::markTestSkipped('Intentional skip for the M2T empty selection check.');
    }
}
