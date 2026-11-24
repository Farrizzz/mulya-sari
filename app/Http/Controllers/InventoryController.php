<?php

namespace App\Http\Controllers;

use App\Services\Access;
use App\Services\StockService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class InventoryController extends Controller
{
    public function stock(Request $r, StockService $stock)
    {
        Access::authorize($r->user(), 'read');

        return view('stock', ['items' => $stock->items()]);
    }

    private function recipes()
    {
        return DB::table('recipes')->join('items', 'items.id', '=', 'recipes.product_id')->where('items.is_active', true)->select('recipes.*', 'items.name')->orderByDesc('recipes.id')->get();
    }

    public function form(Request $r, StockService $stock, string $type)
    {
        abort_unless(isset(StockService::LABELS[$type]), 404);
        Access::authorize($r->user(), $type);
        $recipes = $this->recipes();
        $selected = (int) old('recipe_id', $r->query('recipe_id', $recipes->first()->id ?? 0));

        return view('transaction', ['type' => $type, 'title' => StockService::LABELS[$type], 'items' => $stock->items(), 'recipes' => $recipes, 'selected' => $selected, 'materialIds' => DB::table('recipe_lines')->where('recipe_id', $selected)->pluck('item_id')->all(), 'key' => (string) Str::uuid(), 'originals' => $type === 'adjustment' ? DB::table('stock_transactions')->orderByDesc('id')->get() : collect()]);
    }

    public function preview(Request $r, StockService $stock)
    {
        $data = $stock->input($r->all());
        $preview = $stock->preview($r->user(), $data);
        $token = (string) Str::uuid();
        // Bound session growth and retain recent tokens so successful confirmations can be retried.
        $pending = collect($r->session()->get('confirmations', []))->filter(fn ($p) => $p['expires'] >= time())->take(-19)->all();
        $pending[$token] = ['data' => $data, 'expires' => time() + 1800];
        $r->session()->put('confirmations', $pending);

        return view('confirm', compact('preview', 'data', 'token'));
    }

    public function post(Request $r, StockService $stock)
    {
        $r->validate(['confirmation' => 'required|uuid']);
        $pending = $r->session()->get('confirmations.'.$r->confirmation);
        abort_unless($pending && $pending['expires'] >= time(), 419, 'Konfirmasi kedaluwarsa.');
        try {
            $tx = $stock->post($r->user(), $pending['data']);
        } catch (ValidationException $e) {
            return redirect()->route('transaction.form', $pending['data']['type'])->withErrors($e->errors())->withInput($pending['data']);
        }

        return redirect()->route('transaction.show', $tx->id)->with('success', 'Transaksi berhasil dikonfirmasi. Referensi '.$tx->reference);
    }

    public function show(Request $r, StockService $stock, int $id)
    {
        Access::authorize($r->user(), 'read');
        $tx = DB::table('stock_transactions')->join('users', 'users.id', '=', 'stock_transactions.created_by')->select('stock_transactions.*', 'users.name as recorder')->where('stock_transactions.id', $id)->first();
        abort_unless($tx, 404);

        return view('detail', ['tx' => $tx, 'lines' => DB::table('stock_movements')->where('transaction_id', $id)->get(), 'items' => $stock->items()->keyBy('id'), 'batch' => DB::table('production_batches')->where('transaction_id', $id)->first()]);
    }

    public function plan(Request $r, StockService $stock)
    {
        Access::authorize($r->user(), 'plan');
        $result = null;
        if ($r->filled('planned_qty')) {
            $result = $stock->plan($r->user(), (int) $r->recipe_id, $r->planned_qty);
        }

        return view('plan', ['recipes' => $this->recipes(), 'result' => $result]);
    }

    public function forecast(Request $request, StockService $stock): View|RedirectResponse
    {
        Access::authorize($request->user(), 'read');
        $result = null;
        if ($request->hasAny(['recipe_id', 'target'])) {
            try {
                $data = $request->validate(['recipe_id' => 'required|integer|min:1', 'target' => 'nullable|integer|min:1|max:999999999']);
                $result = $stock->forecast($request->user(), (int) $data['recipe_id'], $data['target'] ?? null);
            } catch (ValidationException $exception) {
                return redirect()->route('forecast')->withErrors($exception->errors());
            }
        }

        return view('forecast', ['recipes' => $this->recipes(), 'result' => $result]);
    }

    public function history(Request $r)
    {
        Access::authorize($r->user(), 'read');
        $rows = DB::table('stock_movements as m')->join('stock_transactions as t', 't.id', '=', 'm.transaction_id')->join('items as i', 'i.id', '=', 'm.item_id')->join('units as u', 'u.id', '=', 'i.unit_id')->join('users', 'users.id', '=', 't.created_by')->select('m.*', 't.reference', 't.occurred_at', 't.reason', 't.original_id', 't.created_at as recorded_at', 'i.name', 'i.code', 'u.symbol', 'users.name as recorder')->orderByDesc('m.id')->paginate(30);

        return view('history', compact('rows'));
    }
}
