<?php declare(strict_types=1);

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class D06_LightsTest extends TestCase
{
    #[Test]
    public function testCanBeCreatedFromValidEmail(): void
    {
        $this->assertEquals(expected: 4, actual: Test::get_plus_two(2));
    }
}