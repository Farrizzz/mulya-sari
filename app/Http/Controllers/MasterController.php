<?php

namespace App\Http\Controllers;

use App\Services\Access;
use App\Services\Quantity;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class MasterController extends Controller
{
    public function index(Request $r, StockService $stock)
    {
        Access::authorize($r->user(), 'read');

        return view('masters', ['items' => $stock->items(), 'units' => DB::table('units')->get(), 'editing' => $r->filled('edit') ? DB::table('items')->find((int) $r->edit) : null]);
    }

    public function save(Request $r)
    {
        Access::authorize($r->user(), 'master');
        $id = $r->input('id');
        $data = $r->validate(['id' => 'nullable|integer|exists:items,id', 'code' => ['required', 'regex:/^[A-Z0-9-]+$/', 'max:40', Rule::unique('items')->ignore($id)], 'name' => 'required|string|max:120', 'type' => 'required|in:RAW_MATERIAL,BREAD', 'unit_id' => 'required|integer|exists:units,id', 'is_active' => 'required|boolean']);
        DB::transaction(function () use ($data, $id) {
            $old = $id ? DB::table('items')->where('id', $id)->lockForUpdate()->first() : null;
            $unit = DB::table('units')->find($data['unit_id']);
            if ($data['type'] === 'BREAD' && $unit->symbol !== 'buah') {
                throw ValidationException::withMessages(['unit_id' => 'Gunakan satuan buah untuk produk roti/pia.']);
            }
            if ($old && ($old->type !== $data['type'] || $old->unit_id != (int) $data['unit_id'])) {
                throw ValidationException::withMessages(['unit_id' => 'Jenis dan satuan tidak dapat diubah. Buat kode baru.']);
            }
            unset($data['id']);
            $data['updated_at'] = now();
            if ($id) {
                DB::table('items')->where('id', $id)->update($data);
            } else {
                DB::table('items')->insert([...$data, 'created_at' => now()]);
            }
        });

        return redirect()->route('masters')->with('success', 'Data barang tersimpan.');
    }

    public function recipes(Request $r, StockService $stock)
    {
        Access::authorize($r->user(), 'read');
        $recipes = DB::table('recipes')->join('items', 'items.id', '=', 'recipes.product_id')->select('recipes.*', 'items.name')->orderByDesc('recipes.id')->get();
        foreach ($recipes as $recipe) {
            $recipe->lines = DB::table('recipe_lines')->join('items', 'items.id', '=', 'recipe_lines.item_id')->join('units', 'units.id', '=', 'items.unit_id')->where('recipe_id', $recipe->id)->get(['items.name', 'quantity', 'symbol']);
        }

        return view('recipes', ['recipes' => $recipes, 'items' => $stock->items()]);
    }

    public function saveRecipe(Request $r)
    {
        Access::authorize($r->user(), 'recipe');
        $data = $r->validate(['product_id' => 'required|integer|exists:items,id', 'yield_qty' => 'required|integer|min:1|max:999999999', 'materials' => 'required|array|max:100']);
        DB::transaction(function () use ($r, $data) {
            $ids = array_merge([$data['product_id']], array_keys(array_filter($data['materials'], fn ($q) => $q !== null && $q !== '')));
            $items = DB::table('items')->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $product = $items[$data['product_id']];
            if ($product->type !== 'BREAD' || ! $product->is_active) {
                throw ValidationException::withMessages(['product_id' => 'Pilih produk roti/pia aktif.']);
            }
            $lines = [];
            foreach ($data['materials'] as $id => $q) {
                if ($q === null || $q === '') {
                    continue;
                }$item = $items[$id] ?? null;
                if (! $item || ! $item->is_active || $item->type !== 'RAW_MATERIAL') {
                    throw ValidationException::withMessages(['materials' => 'Pilih bahan baku aktif.']);
                }
                $scale = DB::table('units')->where('id', $item->unit_id)->value('scale');
                $lines[] = ['item_id' => $id, 'quantity' => Quantity::parse($q, $scale, 'materials.'.$id)];
            }
            if (! $lines) {
                throw ValidationException::withMessages(['materials' => 'Isi setidaknya satu bahan.']);
            }
            $id = DB::table('recipes')->insertGetId(['product_id' => $product->id, 'version' => 1 + (int) DB::table('recipes')->where('product_id', $product->id)->max('version'), 'yield_qty' => $data['yield_qty'], 'created_by' => $r->user()->id, 'created_at' => now(), 'updated_at' => now()]);
            foreach ($lines as $line) {
                DB::table('recipe_lines')->insert([...$line, 'recipe_id' => $id]);
            }
        });

        return back()->with('success', 'Versi resep baru tersimpan. Versi lama tetap tersedia untuk audit.');
    }
}
