<?php declare(strict_types=1);

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class D06_LightsTest extends TestCase
{
    #[Test]
    public function testGridResolvesCorrectCenterLight(): void
    {
        $grid = new LightGrid();
        $grid->add_connection('7', '8');
        $grid->add_connection('6', '8');
        $grid->add_connection('6', '9');
        $grid->add_connection('1', '4');
        $grid->add_connection('1', '6');
        $grid->add_connection('5', '7');
        $grid->add_connection('5', '6');
        $grid->add_connection('5', '2');
        $grid->add_connection('9', '2');
        $grid->add_connection('9', '4');
        $grid->add_connection('3', '1');
        $grid->add_connection('8', '3');

        $grid->calculate_distances_to_edge();

        $result = $grid->get_center_light();

        $this->assertEquals(expected: '6', actual: $result);
    }
}