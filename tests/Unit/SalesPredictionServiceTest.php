<?php

namespace Tests\Unit;

use App\Services\SalesPredictionService;
use Tests\TestCase;

class SalesPredictionServiceTest extends TestCase
{
    public function test_it_fits_a_linear_sales_trend_and_predicts_the_next_period(): void
    {
        $prediction = (new SalesPredictionService)->predict(range(100, 210, 10));

        $this->assertSame(10.0, $prediction['slope']);
        $this->assertSame(100.0, $prediction['intercept']);
        $this->assertSame(220.0, $prediction['prediction']);
        $this->assertSame(155.0, $prediction['average']);
        $this->assertSame(1.0, $prediction['r_squared']);
    }

    public function test_it_rejects_incomplete_sales_history(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new SalesPredictionService)->predict([10]);
    }
}
