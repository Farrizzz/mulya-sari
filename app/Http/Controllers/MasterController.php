<?php

namespace App\Http\Controllers;

use App\Services\Access;
use App\Services\Quantity;
use App\Services\StockService;
use App\Services\StockValuation;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class MasterController extends Controller
{
    public function index(Request $r, StockService $stock): View
    {
        Access::authorize($r->user(), 'read');
        $editing = $r->filled('edit') ? DB::table('items')->find((int) $r->edit) : null;

        return view('masters', [
            'items' => $stock->items(),
            'units' => DB::table('units')->get(),
            'editing' => $editing,
            'editingLocked' => $editing ? $this->hasItemHistory((int) $editing->id) : false,
        ]);
    }

    public function save(Request $r): RedirectResponse
    {
        Access::authorize($r->user(), 'master');
        $defaultScales = ['buah' => 0, 'gram' => 3, 'kg' => 3, 'liter' => 3, 'bal' => 0];
        $rawUnit = $r->input('unit_id');
        if (is_string($rawUnit) && isset($defaultScales[$rawUnit])) {
            DB::table('units')->insertOrIgnore(['symbol' => $rawUnit, 'scale' => $defaultScales[$rawUnit]]);
            $r->merge(['unit_id' => DB::table('units')->where('symbol', $rawUnit)->value('id')]);
        }
        $id = $r->input('id');
        $data = $r->validate([
            'id' => 'nullable|integer|exists:items,id',
            'code' => ['required', 'regex:/^[A-Z0-9-]+$/', 'max:40', Rule::unique('items')->ignore($id)],
            'name' => 'required|string|max:120',
            'type' => 'required|in:RAW_MATERIAL,BREAD',
            'unit_id' => 'required|integer|exists:units,id',
            'is_active' => 'nullable|boolean',
            'pack_unit' => 'nullable|string|max:30',
            'conversion_ratio' => 'nullable',
            'unit_price' => 'nullable',
        ]);
        DB::transaction(function () use ($r, $data, $id): void {
            $old = $id ? DB::table('items')->where('id', $id)->lockForUpdate()->first() : null;
            $unit = DB::table('units')->find($data['unit_id']);
            if ($data['type'] === 'BREAD' && $unit->symbol !== 'buah') {
                throw ValidationException::withMessages(['unit_id' => 'Gunakan satuan buah untuk produk roti/pia.']);
            }
            if ($old && ($old->type !== $data['type'] || (int) $old->unit_id !== (int) $data['unit_id']) && $this->hasItemHistory((int) $old->id)) {
                throw ValidationException::withMessages(['unit_id' => 'Jenis dan satuan tidak dapat diubah karena barang sudah memiliki riwayat stok atau resep.']);
            }

            if ($r->exists('pack_unit')) {
                $trimmedPack = trim((string) ($r->input('pack_unit') ?? ''));
                $packUnit = $trimmedPack !== '' ? $trimmedPack : null;
            } else {
                $packUnit = $old ? $old->pack_unit : null;
            }

            if ($r->exists('conversion_ratio')) {
                $rawRatio = $r->input('conversion_ratio');
                $conversionRatio = ($rawRatio === null || (is_scalar($rawRatio) && trim((string) $rawRatio) === ''))
                    ? '1.000'
                    : Quantity::parse($rawRatio, 3, 'conversion_ratio');
            } else {
                $conversionRatio = $old ? bcadd((string) ($old->conversion_ratio ?? '1'), '0', 3) : '1.000';
            }

            if (bccomp($conversionRatio, '1.000', 3) !== 0 && $packUnit === null) {
                throw ValidationException::withMessages([
                    'pack_unit' => 'Isi nama kemasan (misal: Bal, Sak, atau Dus) jika isi per kemasan bukan 1.',
                ]);
            }

            if ($r->exists('unit_price')) {
                $unitPrice = StockValuation::parseRupiah($r->input('unit_price'), 'unit_price');
            } else {
                $unitPrice = $old ? bcadd((string) ($old->unit_price ?? '0'), '0', 2) : '0.00';
            }

            $isActive = array_key_exists('is_active', $data) && $data['is_active'] !== null
                ? (bool) $data['is_active']
                : ($old ? (bool) $old->is_active : true);
            unset($data['id']);
            $data['pack_unit'] = $packUnit;
            $data['conversion_ratio'] = $conversionRatio;
            $data['unit_price'] = $unitPrice;
            $data['is_active'] = $isActive;
            $data['updated_at'] = now();
            if ($id) {
                DB::table('items')->where('id', $id)->update($data);
            } else {
                DB::table('items')->insert([...$data, 'created_at' => now()]);
            }
        });

        return redirect()->route('masters')->with('success', 'Data barang tersimpan.');
    }

    public function destroy(Request $r, int $id): RedirectResponse
    {
        Access::authorize($r->user(), 'master');

        DB::transaction(function () use ($id): void {
            $item = DB::table('items')->where('id', $id)->lockForUpdate()->first();
            if (! $item) {
                abort(404);
            }
            if ($this->hasItemHistory($id)) {
                throw ValidationException::withMessages([
                    'item' => 'Barang yang sudah tercatat dalam resep atau riwayat stok tidak dapat dihapus.',
                ]);
            }

            DB::table('items')->where('id', $id)->delete();
        });

        return redirect()->route('masters')->with('success', 'Barang berhasil dihapus.');
    }

    private function hasItemHistory(int $itemId): bool
    {
        return DB::table('stock_movements')->where('item_id', $itemId)->exists()
            || DB::table('recipe_lines')->where('item_id', $itemId)->exists()
            || DB::table('recipes')->where('product_id', $itemId)->exists()
            || DB::table('production_batches')->where('product_id', $itemId)->exists();
    }

    private const RECIPE_UNITS = ['gram', 'kg', 'ml', 'liter', 'bal', 'buah'];

    public function recipes(Request $r, StockService $stock)
    {
        Access::authorize($r->user(), 'read');
        $recipes = DB::table('recipes')->join('items', 'items.id', '=', 'recipes.product_id')->select('recipes.*', 'items.name')->orderByDesc('recipes.id')->get();
        foreach ($recipes as $recipe) {
            $recipe->lines = DB::table('recipe_lines')
                ->join('items', 'items.id', '=', 'recipe_lines.item_id')
                ->join('units', 'units.id', '=', 'items.unit_id')
                ->where('recipe_id', $recipe->id)
                ->selectRaw('items.name, recipe_lines.quantity, COALESCE(recipe_lines.unit, units.symbol) as symbol')
                ->get();
        }

        return view('recipes', ['recipes' => $recipes, 'items' => $stock->items()]);
    }

    public function saveRecipe(Request $r)
    {
        Access::authorize($r->user(), 'recipe');
        $data = $r->validate([
            'product_id' => 'required|integer|exists:items,id',
            'yield_qty' => 'required|integer|min:1|max:999999999',
            'materials' => 'required|array|max:100',
        ]);
        DB::transaction(function () use ($r, $data) {
            $filledIds = [];
            foreach ($data['materials'] as $rawId => $entry) {
                $qty = is_array($entry) ? ($entry['quantity'] ?? null) : $entry;
                if ($qty !== null && $qty !== '') {
                    if (! is_int($rawId) && ! ctype_digit((string) $rawId)) {
                        throw ValidationException::withMessages(['materials' => 'Pilih bahan baku aktif.']);
                    }
                    $filledIds[] = (int) $rawId;
                }
            }

            $ids = array_values(array_unique(array_merge([(int) $data['product_id']], $filledIds)));
            $items = DB::table('items')->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $product = $items[(int) $data['product_id']] ?? null;
            if (! $product || $product->type !== 'BREAD' || ! $product->is_active) {
                throw ValidationException::withMessages(['product_id' => 'Pilih produk roti/pia aktif.']);
            }

            $lines = [];
            foreach ($data['materials'] as $rawId => $entry) {
                $isStructured = is_array($entry);
                $rawQty = $isStructured ? ($entry['quantity'] ?? null) : $entry;
                if ($rawQty === null || $rawQty === '') {
                    continue;
                }

                $itemId = (int) $rawId;
                $item = $items[$itemId] ?? null;
                if (! $item || ! $item->is_active || $item->type !== 'RAW_MATERIAL') {
                    throw ValidationException::withMessages(['materials' => 'Pilih bahan baku aktif.']);
                }

                if ($isStructured) {
                    $unit = isset($entry['unit']) && is_string($entry['unit']) ? trim($entry['unit']) : '';
                    if (! in_array($unit, self::RECIPE_UNITS, true)) {
                        throw ValidationException::withMessages(["materials.{$itemId}.unit" => 'Pilih satuan takaran yang valid.']);
                    }
                    $scale = $unit === 'buah' ? 0 : 3;
                    $fieldKey = "materials.{$itemId}.quantity";
                } else {
                    $unit = (string) DB::table('units')->where('id', $item->unit_id)->value('symbol');
                    $scale = (int) DB::table('units')->where('id', $item->unit_id)->value('scale');
                    $fieldKey = "materials.{$itemId}";
                }

                $lines[] = [
                    'item_id' => $itemId,
                    'quantity' => Quantity::parse($rawQty, $scale, $fieldKey),
                    'unit' => $unit,
                ];
            }

            if (! $lines) {
                throw ValidationException::withMessages(['materials' => 'Isi setidaknya satu bahan.']);
            }

            $id = DB::table('recipes')->insertGetId([
                'product_id' => $product->id,
                'version' => 1 + (int) DB::table('recipes')->where('product_id', $product->id)->max('version'),
                'yield_qty' => $data['yield_qty'],
                'created_by' => $r->user()->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ($lines as $line) {
                DB::table('recipe_lines')->insert([...$line, 'recipe_id' => $id]);
            }
        });

        return back()->with('success', 'Versi resep baru tersimpan. Versi lama tetap tersedia untuk audit.');
    }
}
