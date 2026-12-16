<?php

namespace Tests\Unit;

use App\Services\StockValuation;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class StockValuationTest extends TestCase
{
    public function test_formats_pack_quantities_and_exact_rupiah_totals_matching_owner_notebook(): void
    {
        $terigu = StockValuation::presentItem((object) [
            'balance' => '550.000',
            'symbol' => 'kg',
            'scale' => 3,
            'pack_unit' => 'Bal',
            'conversion_ratio' => '25.000',
            'unit_price' => '240000.00',
        ]);

        $this->assertSame('22', $terigu['display_qty']);
        $this->assertSame('Bal', $terigu['display_unit']);
        $this->assertTrue($terigu['has_custom_pack']);
        $this->assertSame('setara 550 kg', $terigu['base_equivalent_label']);
        $this->assertTrue($terigu['has_price']);
        $this->assertSame('Rp 240.000', $terigu['unit_price_formatted']);
        $this->assertSame('5280000', $terigu['total_rupiah']);
        $this->assertSame('Rp 5.280.000', $terigu['total_formatted']);

        $ragi = StockValuation::presentItem((object) [
            'balance' => '11500.000',
            'symbol' => 'gram',
            'scale' => 3,
            'pack_unit' => 'Dus',
            'conversion_ratio' => '10000.000',
            'unit_price' => '740000.00',
        ]);

        $this->assertSame('1,15', $ragi['display_qty']);
        $this->assertSame('Dus', $ragi['display_unit']);
        $this->assertSame('setara 11.500 gram', $ragi['base_equivalent_label']);
        $this->assertSame('851000', $ragi['total_rupiah']);
        $this->assertSame('Rp 851.000', $ragi['total_formatted']);

        // Pecahan berulang 10 / 30 = 1/3 * 300.000 harus tepat Rp 100.000, bukan 0,33 * 300.000 = Rp 99.000.
        $repeating = StockValuation::presentItem((object) [
            'balance' => '10.000',
            'symbol' => 'kg',
            'scale' => 3,
            'pack_unit' => 'Karung',
            'conversion_ratio' => '30.000',
            'unit_price' => '300000.00',
        ]);

        $this->assertSame('0,33', $repeating['display_qty']);
        $this->assertSame('100000', $repeating['total_rupiah']);
        $this->assertSame('Rp 100.000', $repeating['total_formatted']);

        // Tanpa kemasan khusus & tanpa harga (unit_price = 0)
        $plain = StockValuation::presentItem((object) [
            'balance' => '12.500',
            'symbol' => 'kg',
            'scale' => 3,
            'pack_unit' => null,
            'conversion_ratio' => '1.000',
            'unit_price' => '0.00',
        ]);

        $this->assertSame('12,5', $plain['display_qty']);
        $this->assertSame('kg', $plain['display_unit']);
        $this->assertFalse($plain['has_custom_pack']);
        $this->assertNull($plain['base_equivalent_label']);
        $this->assertFalse($plain['has_price']);
        $this->assertNull($plain['unit_price_formatted']);
        $this->assertSame('0', $plain['total_rupiah']);
        $this->assertNull($plain['total_formatted']);

        // Fallback label 'Kemasan' bila data legacy memiliki conversion_ratio != 1 tetapi pack_unit kosong
        $legacyNoLabel = StockValuation::presentItem((object) [
            'balance' => '50.000',
            'symbol' => 'kg',
            'scale' => 3,
            'pack_unit' => null,
            'conversion_ratio' => '25.000',
            'unit_price' => '0.00',
        ]);

        $this->assertSame('2', $legacyNoLabel['display_qty']);
        $this->assertSame('Kemasan', $legacyNoLabel['display_unit']);
        $this->assertTrue($legacyNoLabel['has_custom_pack']);
        $this->assertSame('setara 50 kg', $legacyNoLabel['base_equivalent_label']);
    }

    public function test_parses_indonesian_rupiah_inputs_safely_and_rejects_invalid_values(): void
    {
        $this->assertSame('0.00', StockValuation::parseRupiah(null));
        $this->assertSame('0.00', StockValuation::parseRupiah(''));
        $this->assertSame('0.00', StockValuation::parseRupiah('0'));
        $this->assertSame('240000.00', StockValuation::parseRupiah('240000'));
        $this->assertSame('240000.00', StockValuation::parseRupiah('240.000'));
        $this->assertSame('1200000.00', StockValuation::parseRupiah('1.200.000'));
        $this->assertSame('240000.00', StockValuation::parseRupiah('240000.00'));
        $this->assertSame('240000.50', StockValuation::parseRupiah('240.000,50'));

        foreach (['-5000', 'abc', '0.500', '12.34.56'] as $invalid) {
            try {
                StockValuation::parseRupiah($invalid);
                $this->fail("Input tidak valid '{$invalid}' seharusnya ditolak.");
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('unit_price', $exception->errors());
            }
        }
    }
}
