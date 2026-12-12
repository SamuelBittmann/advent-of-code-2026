<?php declare(strict_types=1);

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class D06_LightsTest extends TestCase
{
    #[Test]
    public function testGridResolvesCorrectCenterLight(): void
    {
        $gridBuilder = new LightGridBuilder();
        $gridBuilder->add_connection('7', '8');
        $gridBuilder->add_connection('6', '8');
        $gridBuilder->add_connection('6', '9');
        $gridBuilder->add_connection('1', '4');
        $gridBuilder->add_connection('1', '6');
        $gridBuilder->add_connection('5', '7');
        $gridBuilder->add_connection('5', '6');
        $gridBuilder->add_connection('5', '2');
        $gridBuilder->add_connection('9', '2');
        $gridBuilder->add_connection('9', '4');
        $gridBuilder->add_connection('3', '1');
        $gridBuilder->add_connection('8', '3');

        $grid = $gridBuilder->build();

        $result = $grid->get_center_light();

        $this->assertEquals(expected: '6', actual: $result);
    }
}