<?php

namespace Tests\Unit;

use App\Services\StockAlert;
use PHPUnit\Framework\TestCase;

class StockAlertTest extends TestCase
{
    public function test_classifies_stock_as_empty_low_or_safe(): void
    {
        $this->assertSame(StockAlert::EMPTY, StockAlert::status('0.000', '10'));
        $this->assertSame(StockAlert::EMPTY, StockAlert::status('-2', '10'));
        $this->assertSame(StockAlert::LOW, StockAlert::status('10.000', '10'));
        $this->assertSame(StockAlert::LOW, StockAlert::status('2,5', '5'));
        $this->assertSame(StockAlert::SAFE, StockAlert::status('550.000', '100'));
        $this->assertSame(StockAlert::SAFE, StockAlert::status(1));
    }

    public function test_invalid_values_are_treated_as_zero(): void
    {
        $this->assertSame(StockAlert::EMPTY, StockAlert::status(null));
        $this->assertSame(StockAlert::EMPTY, StockAlert::status('abc', '5'));
        $this->assertSame(StockAlert::SAFE, StockAlert::status('3', 'xyz'));
    }

    public function test_labels_and_restock_flag(): void
    {
        $this->assertSame('Stok habis', StockAlert::label(StockAlert::EMPTY));
        $this->assertSame('Stok menipis', StockAlert::label(StockAlert::LOW));
        $this->assertSame('Stok aman', StockAlert::label(StockAlert::SAFE));
        $this->assertSame('Status tidak dikenal', StockAlert::label('lainnya'));

        $this->assertTrue(StockAlert::needsRestock('0'));
        $this->assertTrue(StockAlert::needsRestock('4', '5'));
        $this->assertFalse(StockAlert::needsRestock('50', '5'));
    }
}
