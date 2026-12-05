<?php

namespace App\Http\Controllers;

use App\Services\Access;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DebtController extends Controller
{
    public function index(Request $request): View
    {
        Access::authorize($request->user(), 'debt');

        $debts = DB::table('debts')
            ->orderByRaw("CASE WHEN status = 'belum_lunas' THEN 0 ELSE 1 END")
            ->orderBy('due_date')
            ->orderByDesc('id')
            ->paginate(30);

        $unpaidReceivable = (string) DB::table('debts')
            ->where('type', 'piutang')
            ->where('status', 'belum_lunas')
            ->sum('amount');

        $unpaidPayable = (string) DB::table('debts')
            ->where('type', 'hutang')
            ->where('status', 'belum_lunas')
            ->sum('amount');

        return view('debts.index', [
            'debts' => $debts,
            'unpaidReceivable' => $unpaidReceivable,
            'unpaidPayable' => $unpaidPayable,
        ]);
    }

    public function create(Request $request): View
    {
        Access::authorize($request->user(), 'debt');

        return view('debts.form', ['debt' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        Access::authorize($request->user(), 'debt');
        $data = $this->validated($request);
        $now = now();

        DB::table('debts')->insert([
            ...$data,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return redirect()->route('debts.index')->with('success', 'Catatan keuangan berhasil disimpan.');
    }

    public function edit(Request $request, int $id): View
    {
        Access::authorize($request->user(), 'debt');
        $debt = DB::table('debts')->find($id);
        abort_unless($debt, 404);

        return view('debts.form', ['debt' => $debt]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        Access::authorize($request->user(), 'debt');
        $debt = DB::table('debts')->find($id);
        abort_unless($debt, 404);

        $data = $this->validated($request);

        DB::table('debts')->where('id', $id)->update([
            ...$data,
            'updated_at' => now(),
        ]);

        return redirect()->route('debts.index')->with('success', 'Catatan keuangan berhasil diperbarui.');
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        Access::authorize($request->user(), 'debt');
        $deleted = DB::table('debts')->where('id', $id)->delete();
        abort_unless($deleted, 404);

        return redirect()->route('debts.index')->with('success', 'Catatan keuangan berhasil dihapus.');
    }

    /**
     * @return array{partner_name: string, type: string, amount: string, status: string, due_date: string}
     */
    private function validated(Request $request): array
    {
        if (is_string($request->input('amount'))) {
            $request->merge([
                'amount' => str_replace(',', '.', trim($request->input('amount'))),
            ]);
        }

        $data = $request->validate([
            'partner_name' => 'required|string|max:255',
            'type' => 'required|in:hutang,piutang',
            'amount' => 'required|numeric|min:0.01|max:99999999999999.99',
            'status' => 'required|in:belum_lunas,lunas',
            'due_date' => 'required|date_format:Y-m-d',
        ]);

        return [
            'partner_name' => trim($data['partner_name']),
            'type' => $data['type'],
            'amount' => number_format((float) $data['amount'], 2, '.', ''),
            'status' => $data['status'],
            'due_date' => $data['due_date'],
        ];
    }
}
