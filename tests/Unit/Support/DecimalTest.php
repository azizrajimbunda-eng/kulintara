<?php

namespace Tests\Unit\Support;

use App\Support\Decimal;
use Tests\TestCase;

class DecimalTest extends TestCase
{
    public function test_it_normalizes_a_null_aggregate_to_zero()
    {
        $this->assertSame('0.00', Decimal::fromAggregate(null));
    }

    public function test_it_normalizes_an_int_aggregate()
    {
        $this->assertSame('150.00', Decimal::fromAggregate(150));
    }

    public function test_it_passes_a_numeric_string_straight_through_bcadd_without_float_round_tripping()
    {
        // A value with more significant digits than a float can represent
        // exactly; a (float) cast would corrupt it, bcadd() will not.
        $this->assertSame('10000000000000.13', Decimal::fromAggregate('10000000000000.13'));
    }

    public function test_it_falls_back_to_number_format_for_an_already_lossy_float()
    {
        $this->assertSame('99.99', Decimal::fromAggregate(99.99));
    }

    public function test_it_pads_a_scale_1_string_to_scale_2()
    {
        $this->assertSame('5.10', Decimal::fromAggregate('5.1'));
    }
}
