<?php

namespace App\Http\Controllers;

use App\Services\Access;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DebtController extends Controller
{
    /**
     * Halaman utama Buku Keuangan: satu baris per pengepul/rekan beserta sisa tagihannya.
     */
    public function index(Request $request): View
    {
        Access::authorize($request->user(), 'debt');

        $today = now()->toDateString();

        $partners = DB::table('partners')
            ->leftJoin('debts', 'debts.partner_id', '=', 'partners.id')
            ->groupBy('partners.id', 'partners.name', 'partners.phone')
            ->select([
                'partners.id',
                'partners.name',
                'partners.phone',
                DB::raw("COALESCE(SUM(CASE WHEN debts.type = 'piutang' AND debts.status = 'belum_lunas' THEN debts.amount ELSE 0 END), 0) AS receivable"),
                DB::raw("COALESCE(SUM(CASE WHEN debts.type = 'hutang' AND debts.status = 'belum_lunas' THEN debts.amount ELSE 0 END), 0) AS payable"),
                DB::raw('COUNT(debts.id) AS entries'),
                DB::raw("SUM(CASE WHEN debts.status = 'belum_lunas' THEN 1 ELSE 0 END) AS open_entries"),
                DB::raw("MIN(CASE WHEN debts.status = 'belum_lunas' THEN debts.due_date END) AS next_due"),
            ])
            ->get()
            ->map(function ($partner) use ($today) {
                $partner->open_entries = (int) $partner->open_entries;
                $partner->entries = (int) $partner->entries;
                $partner->next_due = $partner->next_due ? substr((string) $partner->next_due, 0, 10) : null;
                $partner->overdue = $partner->next_due !== null && $partner->next_due < $today;

                return $partner;
            })
            ->sort(function ($a, $b) {
                // Rekan yang masih punya tagihan tampil dulu, urut jatuh tempo terdekat, lalu nama.
                return [$a->open_entries === 0, $a->next_due ?? '9999-12-31', mb_strtolower($a->name)]
                    <=> [$b->open_entries === 0, $b->next_due ?? '9999-12-31', mb_strtolower($b->name)];
            })
            ->values();

        $unpaid = DB::table('debts')
            ->where('status', 'belum_lunas')
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'piutang' THEN amount ELSE 0 END), 0) AS receivable")
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'hutang' THEN amount ELSE 0 END), 0) AS payable")
            ->first();

        return view('debts.index', [
            'partners' => $partners,
            'unpaidReceivable' => (string) $unpaid->receivable,
            'unpaidPayable' => (string) $unpaid->payable,
            'overdueCount' => $partners->where('overdue', true)->count(),
        ]);
    }

    public function create(Request $request): View
    {
        Access::authorize($request->user(), 'debt');

        $partners = $this->partnerOptions();
        $selected = $request->integer('rekan') ?: null;

        return view('debts.form', [
            'debt' => null,
            'partners' => $partners,
            'selectedPartner' => $partners->firstWhere('id', $selected)?->id,
        ]);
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

        return redirect()->route('debts.partners.show', $data['partner_id'])
            ->with('success', 'Catatan keuangan berhasil disimpan.');
    }

    public function edit(Request $request, int $id): View
    {
        Access::authorize($request->user(), 'debt');
        $debt = DB::table('debts')->find($id);
        abort_unless($debt, 404);

        return view('debts.form', [
            'debt' => $debt,
            'partners' => $this->partnerOptions(),
            'selectedPartner' => (int) $debt->partner_id,
        ]);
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

        return redirect()->route('debts.partners.show', $data['partner_id'])
            ->with('success', 'Catatan keuangan berhasil diperbarui.');
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        Access::authorize($request->user(), 'debt');
        $debt = DB::table('debts')->find($id);
        abort_unless($debt, 404);

        DB::table('debts')->where('id', $id)->delete();

        return redirect()->route('debts.partners.show', $debt->partner_id)
            ->with('success', 'Catatan keuangan berhasil dihapus.');
    }

    private function partnerOptions()
    {
        return DB::table('partners')->orderByRaw('LOWER(name)')->get(['id', 'name']);
    }

    /**
     * @return array{partner_id: int, type: string, amount: string, status: string, due_date: string}
     */
    private function validated(Request $request): array
    {
        if (is_string($request->input('amount'))) {
            $request->merge([
                'amount' => str_replace(',', '.', trim($request->input('amount'))),
            ]);
        }

        $data = $request->validate([
            'partner_id' => 'required|integer|exists:partners,id',
            'type' => 'required|in:hutang,piutang',
            'amount' => 'required|numeric|min:0.01|max:99999999999999.99',
            'status' => 'required|in:belum_lunas,lunas',
            'due_date' => 'required|date_format:Y-m-d',
        ], [
            'partner_id.required' => 'Pilih pengepul/rekan.',
            'partner_id.exists' => 'Pengepul/rekan tidak ditemukan.',
        ]);

        return [
            'partner_id' => (int) $data['partner_id'],
            'type' => $data['type'],
            'amount' => number_format((float) $data['amount'], 2, '.', ''),
            'status' => $data['status'],
            'due_date' => $data['due_date'],
        ];
    }
}
