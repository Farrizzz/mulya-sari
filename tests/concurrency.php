<?php

use App\Models\User;
use App\Services\StockService;
use Database\Seeders\InventoryTestSeeder;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

// Run only against a disposable PostgreSQL *_test database. This script resets it.
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

function demand(bool $condition, string $message): void
{
    if (! $condition) {
        throw new RuntimeException($message);
    }
}
if (! app()->environment('testing') || DB::getDriverName() !== 'pgsql' || ! str_ends_with(config('database.connections.pgsql.database'), '_test')) {
    fwrite(STDERR, "Refusing: set APP_ENV=testing, DB_CONNECTION=pgsql and a disposable DB_DATABASE ending _test.\n");
    exit(2);
}
if (($argv[1] ?? '') === 'worker') {
    DB::statement("SET application_name = 'mulia-race-worker'");
    $data = json_decode(base64_decode($argv[2]), true, 512, JSON_THROW_ON_ERROR);
    echo "READY\n";
    fflush(STDOUT);
    if (trim((string) fgets(STDIN)) !== 'GO') {
        exit(2);
    }
    try {
        $tx = app(StockService::class)->post(User::where('email', 'persediaan@demo.test')->firstOrFail(), $data);
        echo json_encode(['status' => 'posted', 'reference' => $tx->reference])."\n";
    } catch (ValidationException $e) {
        echo json_encode(['status' => 'rejected', 'errors' => $e->errors()])."\n";
    }
    exit;
}
function race(array $requests, int $itemId): array
{
    $jobs = [];
    DB::beginTransaction();
    DB::table('items')->where('id', $itemId)->lockForUpdate()->first();
    try {
        foreach ($requests as $data) {
            $proc = proc_open([PHP_BINARY, __FILE__, 'worker', base64_encode(json_encode($data))], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, dirname(__DIR__));
            demand(is_resource($proc), 'Could not launch worker');
            stream_set_timeout($pipes[1], 20);
            $jobs[] = [$proc, $pipes];
        }
        foreach ($jobs as [$proc,$pipes]) {
            demand(trim((string) fgets($pipes[1])) === 'READY', 'Worker did not become ready');
        }
        foreach ($jobs as [$proc,$pipes]) {
            fwrite($pipes[0], "GO\n");
            fflush($pipes[0]);
            fclose($pipes[0]);
        }
        // Prove overlap: both requests must be waiting on DB locks before we release stock.
        $deadline = microtime(true) + 10;
        $waiting = 0;
        do {
            $waiting = (int) DB::selectOne("SELECT count(*) AS n FROM pg_stat_activity WHERE application_name='mulia-race-worker' AND wait_event_type='Lock'")->n;
            if ($waiting < 2) {
                usleep(20000);
            }
        } while ($waiting < 2 && microtime(true) < $deadline);
        demand($waiting === 2, 'Did not observe two simultaneous DB lock waiters');
        DB::commit();
        $result = [];
        foreach ($jobs as [$proc,$pipes]) {
            $output = stream_get_contents($pipes[1]);
            $error = stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            demand(proc_close($proc) === 0, 'Worker error: '.$error);
            $result[] = json_decode(trim($output), true, 512, JSON_THROW_ON_ERROR);
        }

        return $result;
    } catch (Throwable $e) {
        if (DB::transactionLevel()) {
            DB::rollBack();
        }foreach ($jobs as [$proc,$pipes]) {
            if (is_resource($proc)) {
                proc_terminate($proc);
            }
        }throw $e;
    }
}
demand(str_ends_with(DB::selectOne('SELECT current_database() AS name')->name, '_test'), 'Connected database must end _test');
Artisan::call('migrate:fresh', ['--force' => true]);
Artisan::call('db:seed', ['--class' => InventoryTestSeeder::class, '--force' => true]);
$stock = app(StockService::class);
$bread = DB::table('items')->where('code', 'DEMO-RTI')->value('id');
$corrector = User::where('email', 'korektor@demo.test')->firstOrFail();
$base = ['type' => 'dispatch', 'item_id' => $bread, 'quantity' => '15', 'reason' => 'Concurrent DEMO', 'occurred_at' => now()->toDateString()];
for ($round = 1; $round <= 5; $round++) {
    $topup = bcsub('20', $stock->balance($bread), 0);
    $stock->post($corrector, [...$base, 'type' => 'adjustment', 'quantity' => $topup, 'idempotency_key' => (string) Str::uuid()]);
    $result = race([[...$base, 'idempotency_key' => (string) Str::uuid()], [...$base, 'idempotency_key' => (string) Str::uuid()]], $bread);
    demand(count(array_filter($result, fn ($r) => $r['status'] === 'posted')) === 1, 'Exactly one dispatch must post');
    demand($stock->balance($bread) === '5.000', 'Expected balance 5');
    echo "PASS concurrent round {$round}: one of two dispatches succeeds, stock 20 -> 5 (two lock waiters observed)\n";
}
$stock->post($corrector, [...$base, 'type' => 'adjustment', 'quantity' => '15', 'idempotency_key' => (string) Str::uuid()]);
$same = [...$base, 'idempotency_key' => (string) Str::uuid()];
$before = DB::table('stock_transactions')->count();
$result = race([$same, $same], $bread);
demand($result[0]['status'] === 'posted' && $result[1]['status'] === 'posted', 'Both retries must resolve');
demand($result[0]['reference'] === $result[1]['reference'], 'Reference must match');
demand(DB::table('stock_transactions')->count() === $before + 1, 'Retry created duplicate');
demand($stock->balance($bread) === '5.000', 'Retry changed stock twice');
echo "PASS concurrent identical keys: one transaction, same reference\n";
foreach ($stock->items() as $item) {
    demand(bccomp((string) $item->balance, $stock->balance($item->id), 3) === 0, 'Ledger mismatch');
}
echo "PASS PostgreSQL ledger reconciliation\n";
