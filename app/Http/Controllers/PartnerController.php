<?php

namespace App\Http\Controllers;

use App\Services\Access;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Data pengepul/rekan di Buku Keuangan beserta riwayat hutang-piutangnya.
 */
class PartnerController extends Controller
{
    public function show(Request $request, int $id): View
    {
        Access::authorize($request->user(), 'debt');
        $partner = DB::table('partners')->find($id);
        abort_unless($partner, 404);

        $debts = DB::table('debts')
            ->where('partner_id', $id)
            ->orderByRaw("CASE WHEN status = 'belum_lunas' THEN 0 ELSE 1 END")
            ->orderBy('due_date')
            ->orderByDesc('id')
            ->get();

        $totals = DB::table('debts')
            ->where('partner_id', $id)
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'piutang' AND status = 'belum_lunas' THEN amount ELSE 0 END), 0) AS receivable")
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'hutang' AND status = 'belum_lunas' THEN amount ELSE 0 END), 0) AS payable")
            ->selectRaw("COALESCE(SUM(CASE WHEN status = 'lunas' THEN amount ELSE 0 END), 0) AS settled")
            ->first();

        return view('debts.partner', [
            'partner' => $partner,
            'debts' => $debts,
            'receivable' => (string) $totals->receivable,
            'payable' => (string) $totals->payable,
            'settled' => (string) $totals->settled,
            'today' => now()->toDateString(),
        ]);
    }

    public function create(Request $request): View
    {
        Access::authorize($request->user(), 'debt');

        return view('debts.partner-form', ['partner' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        Access::authorize($request->user(), 'debt');
        $data = $this->validated($request);
        $now = now();

        $id = DB::table('partners')->insertGetId([
            ...$data,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return redirect()->route('debts.partners.show', $id)
            ->with('success', 'Pengepul/rekan berhasil ditambahkan.');
    }

    public function edit(Request $request, int $id): View
    {
        Access::authorize($request->user(), 'debt');
        $partner = DB::table('partners')->find($id);
        abort_unless($partner, 404);

        return view('debts.partner-form', ['partner' => $partner]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        Access::authorize($request->user(), 'debt');
        abort_unless(DB::table('partners')->where('id', $id)->exists(), 404);

        DB::table('partners')->where('id', $id)->update([
            ...$this->validated($request, $id),
            'updated_at' => now(),
        ]);

        return redirect()->route('debts.partners.show', $id)
            ->with('success', 'Data pengepul/rekan berhasil diperbarui.');
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        Access::authorize($request->user(), 'debt');
        abort_unless(DB::table('partners')->where('id', $id)->exists(), 404);

        if (DB::table('debts')->where('partner_id', $id)->exists()) {
            return redirect()->route('debts.partners.show', $id)
                ->withErrors(['partner' => 'Rekan ini masih punya catatan. Hapus catatannya dulu sebelum menghapus rekan.']);
        }

        DB::table('partners')->where('id', $id)->delete();

        return redirect()->route('debts.index')->with('success', 'Pengepul/rekan berhasil dihapus.');
    }

    /**
     * @return array{name: string, phone: ?string, notes: ?string}
     */
    private function validated(Request $request, ?int $ignoreId = null): array
    {
        $request->merge([
            'name' => trim((string) $request->input('name')),
            'phone' => trim((string) $request->input('phone')) ?: null,
            'notes' => trim((string) $request->input('notes')) ?: null,
        ]);

        $data = $request->validate([
            'name' => [
                'required', 'string', 'max:255',
                // Nama tidak boleh dobel meski beda huruf besar/kecil ("Pak Eful" = "pak eful").
                function (string $attribute, string $value, \Closure $fail) use ($ignoreId) {
                    $taken = DB::table('partners')
                        ->whereRaw('LOWER(name) = ?', [mb_strtolower($value)])
                        ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
                        ->exists();
                    if ($taken) {
                        $fail('Nama ini sudah terdaftar sebagai pengepul/rekan.');
                    }
                },
            ],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+()\-\s]+$/'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'phone.regex' => 'Nomor HP hanya boleh berisi angka, spasi, +, -, dan tanda kurung.',
        ]);

        return [
            'name' => $data['name'],
            'phone' => $data['phone'] ?? null,
            'notes' => $data['notes'] ?? null,
        ];
    }
}
