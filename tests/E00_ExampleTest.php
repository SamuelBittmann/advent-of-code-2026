<?php declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\Test;

final class E00_ExampleTest extends TestCase
{
    #[Test]
    public function execute_returnsCorrectResult(): void
    {
        $this->assertSame("Hello world", E00_Example::generateValue());
    }
}