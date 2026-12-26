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
    /**
     * Asumsi konversi satuan produksi: 1 Bal = 20 Buah.
     * Ubah nilai konstanta ini jika isi buah per bal di lapangan berubah.
     */
    public const BUAH_PER_BAL = 20;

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
        $isDailyProduction = in_array($type, ['production', 'dispatch'], true);
        if ($isDailyProduction) {
            Access::authorize($r->user(), 'production');
        }
        $recipes = $this->recipes();
        $selected = (int) old('recipe_id', $r->query('recipe_id', $recipes->first()->id ?? 0));
        $recipeMeta = $isDailyProduction && $selected > 0
            ? $stock->recipeMaterialsForForm($selected)
            : ['recipe' => null, 'materials' => []];

        return view('transaction', [
            'type' => $type,
            'isDailyProduction' => $isDailyProduction,
            'title' => $isDailyProduction ? 'Produksi Harian' : StockService::LABELS[$type],
            'items' => $stock->items(),
            'recipes' => $recipes,
            'selected' => $selected,
            'selectedRecipe' => $recipeMeta['recipe'],
            'recipeMaterials' => $recipeMeta['materials'],
            'materialIds' => array_keys($recipeMeta['materials']),
            'key' => (string) Str::uuid(),
            'dispatchKey' => (string) Str::uuid(),
            'buahPerBal' => self::BUAH_PER_BAL,
            'originals' => $type === 'adjustment' ? DB::table('stock_transactions')->orderByDesc('id')->get() : collect(),
        ]);
    }

    public function preview(Request $r, StockService $stock)
    {
        $rawInput = $r->all();
        $dispatchArea = '';
        $dispatchData = null;

        if (($rawInput['type'] ?? null) === 'production' && $r->has('output_bal')) {
            Access::authorize($r->user(), 'production');
            $daily = $r->validate([
                'output_bal' => 'required|integer|min:1|max:49999999',
                'dispatch_area' => 'nullable|string|max:450',
                'dispatch_idempotency_key' => 'nullable|uuid',
            ]);
            // Konversi input Jumlah (Bal) menjadi satuan dasar Buah (1 Bal = BUAH_PER_BAL Buah).
            $outputBuah = (int) $daily['output_bal'] * self::BUAH_PER_BAL;
            $rawInput['output'] = (string) $outputBuah;

            // Isi otomatis bahan baku yang dikosongkan berdasarkan proporsi hasil terhadap acuan resep.
            $autoMaterials = $stock->autofillProductionMaterials((int) ($rawInput['recipe_id'] ?? 0), $outputBuah);
            if ($autoMaterials !== []) {
                $submittedMaterials = is_array($rawInput['materials'] ?? null) ? $rawInput['materials'] : [];
                foreach ($autoMaterials as $matItemId => $autoQty) {
                    $existingVal = $submittedMaterials[$matItemId] ?? null;
                    if ($existingVal === null || (is_scalar($existingVal) && trim((string) $existingVal) === '')) {
                        $submittedMaterials[$matItemId] = $autoQty;
                    }
                }
                $rawInput['materials'] = $submittedMaterials;
            }

            $dispatchArea = trim((string) ($daily['dispatch_area'] ?? ''));
            if ($dispatchArea !== '') {
                Access::authorize($r->user(), 'dispatch');
            }
        }

        $data = $stock->input($rawInput);
        $preview = $stock->preview($r->user(), $data);

        if ($data['type'] === 'production' && $dispatchArea !== '') {
            $dispatchData = $stock->input([
                'type' => 'dispatch',
                'idempotency_key' => $r->input('dispatch_idempotency_key') ?: (string) Str::uuid(),
                'occurred_at' => $data['occurred_at'],
                'item_id' => $preview['recipe']->product_id,
                'quantity' => $data['output'],
                'reason' => 'Pengiriman area: '.$dispatchArea,
            ]);

            foreach ($preview['lines'] as $line) {
                if ($line['movement_type'] === 'PRODUCTION_OUTPUT') {
                    $dispatchItem = clone $line['item'];
                    $dispatchItem->name = $line['item']->name.' (Kirim: '.$dispatchArea.')';
                    $dispatchDelta = bcsub('0', bcadd((string) $dispatchData['quantity'], '0', 3), 3);
                    $afterDispatch = bcadd((string) $line['after'], $dispatchDelta, 3);
                    $preview['lines'][] = [
                        'item' => $dispatchItem,
                        'before' => $line['after'],
                        'delta' => $dispatchDelta,
                        'after' => $afterDispatch,
                        'movement_type' => 'DISPATCH',
                    ];
                    break;
                }
            }
        }

        $token = (string) Str::uuid();
        // Bound session growth and retain recent tokens so successful confirmations can be retried.
        $pending = collect($r->session()->get('confirmations', []))->filter(fn ($p) => $p['expires'] >= time())->take(-19)->all();
        $formInput = $r->except('_token');
        if (isset($rawInput['materials']) && is_array($rawInput['materials'])) {
            $formInput['materials'] = $rawInput['materials'];
        }
        $pending[$token] = [
            'data' => $data,
            'dispatch_data' => $dispatchData,
            'form_input' => $formInput,
            'expires' => time() + 1800,
        ];
        $r->session()->put('confirmations', $pending);

        return view('confirm', compact('preview', 'data', 'token'));
    }

    public function post(Request $r, StockService $stock)
    {
        $r->validate(['confirmation' => 'required|uuid']);
        $pending = $r->session()->get('confirmations.'.$r->confirmation);
        abort_unless($pending && $pending['expires'] >= time(), 419, 'Konfirmasi kedaluwarsa.');
        try {
            // Simpan transaksi produksi terlebih dahulu, lalu lanjutkan pengiriman (dispatch) jika area diisi.
            $tx = $stock->post($r->user(), $pending['data']);
            $dispatchTx = null;
            if (! empty($pending['dispatch_data'])) {
                $dispatchTx = $stock->post($r->user(), $pending['dispatch_data']);
            }
        } catch (ValidationException $e) {
            return redirect()->route('transaction.form', $pending['data']['type'])->withErrors($e->errors())->withInput($pending['form_input'] ?? $pending['data']);
        }

        $message = $dispatchTx
            ? 'Produksi Harian berhasil dikonfirmasi. Referensi produksi '.$tx->reference.' & pengiriman '.$dispatchTx->reference
            : 'Transaksi berhasil dikonfirmasi. Referensi '.$tx->reference;

        return redirect()->route('transaction.show', $tx->id)->with('success', $message);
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

        $aiForecast = $stock->predictMaterialsWithAi();

        return view('forecast', [
            'recipes' => $this->recipes(),
            'result' => $result,
            'aiForecast' => $aiForecast,
        ]);
    }

    public function history(Request $r)
    {
        Access::authorize($r->user(), 'read');
        $rows = DB::table('stock_movements as m')->join('stock_transactions as t', 't.id', '=', 'm.transaction_id')->join('items as i', 'i.id', '=', 'm.item_id')->join('units as u', 'u.id', '=', 'i.unit_id')->join('users', 'users.id', '=', 't.created_by')->select('m.*', 't.reference', 't.occurred_at', 't.reason', 't.original_id', 't.created_at as recorded_at', 'i.name', 'i.code', 'u.symbol', 'users.name as recorder')->orderByDesc('m.id')->paginate(30);

        return view('history', compact('rows'));
    }
}
