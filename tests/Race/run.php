<?php

use App\Models\Court;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;

$root = dirname(__DIR__, 2);
chdir($root);
require 'vendor/autoload.php';
$_ENV['APP_ENV'] = $_SERVER['APP_ENV'] = 'testing';
putenv('APP_ENV=testing');
$app = require 'bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
set_exception_handler(static function (Throwable $error): void {
    fwrite(STDERR, 'Race test failed: '.get_class($error).' on line '.$error->getLine().PHP_EOL);
    exit(1);
});

if (
    ! is_file('.env.testing') || ! extension_loaded('curl') || $app->configurationIsCached()
    || ! app()->environment('testing') || config('database.default') !== 'mysql'
    || config('database.connections.mysql.host') !== '127.0.0.1'
    || DB::selectOne('SELECT DATABASE() AS db')->db !== 'court_booking_api_test'
) {
    throw new RuntimeException('Requires uncached local court_booking_api_test, .env.testing and PHP curl.');
}

$servers = $clients = $users = $slots = [];
$court = null;
try {
    // The coordinator holds exactly one row lock, for the selected slot.
    $waitSql = str_contains(DB::selectOne('SELECT VERSION() AS v')->v, 'MariaDB')
        ? 'SELECT COUNT(DISTINCT w.requesting_trx_id) AS n
           FROM information_schema.INNODB_LOCK_WAITS w
           JOIN information_schema.INNODB_TRX t ON t.trx_id = w.blocking_trx_id
           WHERE t.trx_mysql_thread_id = CONNECTION_ID()'
        : 'SELECT COUNT(DISTINCT w.REQUESTING_THREAD_ID) AS n
           FROM performance_schema.data_lock_waits w
           JOIN performance_schema.threads t ON t.THREAD_ID = w.BLOCKING_THREAD_ID
           WHERE t.PROCESSLIST_ID = CONNECTION_ID()';

    foreach ([18080, 18081] as $port) {
        $server = new Process([PHP_BINARY, '-S', "127.0.0.1:$port", '-t', 'public', 'public/index.php'], $root, ['APP_ENV' => 'testing']);
        $server->setTimeout(null);
        $server->start();
        $servers[$port] = $server;
    }
    foreach ($servers as $port => $server) {
        $until = microtime(true) + 60;
        do {
            if (! $server->isRunning()) {
                throw new RuntimeException("Cannot start test server on $port.");
            }
            $ping = curl_init("http://127.0.0.1:$port/api/slots?perPage=1");
            curl_setopt_array($ping, [CURLOPT_RETURNTRANSFER => true, CURLOPT_PROXY => '', CURLOPT_TIMEOUT => 40]);
            $body = curl_exec($ping);
            if (curl_getinfo($ping, CURLINFO_RESPONSE_CODE) === 200 && isset(json_decode($body, true)['meta'])) {
                break;
            }
            usleep(100000);
        } while (microtime(true) < $until);
        if (! $server->isRunning() || curl_getinfo($ping, CURLINFO_RESPONSE_CODE) !== 200) {
            throw new RuntimeException("Server $port is not ready. Check migrations and .env.testing.");
        }
        $users[$port] = User::factory()->create();
        $tokens[$port] = $users[$port]->createToken('race')->plainTextToken;
    }
    $court = Court::create(['name' => 'Race '.bin2hex(random_bytes(8))]);
    for ($round = 1; $round <= 5; $round++) {
        $start = now('UTC')->toImmutable()->addDays($round);
        $slot = $court->slots()->create(['start_time' => $start, 'end_time' => $start->addHour()]);
        $slots[] = $slot->id;
        DB::beginTransaction();
        DB::table('slots')->where('id', $slot->id)->lockForUpdate()->first();
        foreach ($servers as $port => $server) {
            if (! $server->isRunning()) {
                throw new RuntimeException('Test server exited.');
            }
            $client = new Process([PHP_BINARY, __DIR__.'/client.php']);
            $client->setInput(json_encode([$port, $tokens[$port], $slot->id]));
            $client->setTimeout(70);
            $client->start();
            $clients[$port] = $client;
        }
        // Prove both connections are simultaneously waiting for this slot.
        $until = microtime(true) + 40;
        do {
            foreach ($clients as $client) {
                $client->isRunning();
            }
            $waiting = (int) DB::selectOne($waitSql)->n;
            if ($waiting >= 2) {
                break;
            }
            usleep(150000);
        } while (microtime(true) < $until);
        DB::commit();
        $codes = [];
        foreach ($clients as $port => $client) {
            $client->wait();
            $codes[$port] = (int) $client->getOutput();
        }
        $rows = DB::table('bookings')->where('slot_id', $slot->id)->where('status', 'confirmed')->get();
        printf("Round %d: concurrent=%d, HTTP %d/%d, confirmed=%d\n", $round, $waiting, $codes[18080], $codes[18081], $rows->count());
        $winner = array_search(201, $codes, true);
        if (
            $waiting < 2 || ! $winner || ! in_array(409, $codes, true) || $rows->count() !== 1
            || $rows->first()->user_id != $users[$winner]->id
        ) {
            throw new RuntimeException('Race check failed or overlap was not proven.');
        }
    }
    $duplicates = DB::select("SELECT slot_id, COUNT(*) AS confirmed_count FROM bookings WHERE status='confirmed' GROUP BY slot_id HAVING COUNT(*) > 1");
    if ($duplicates) {
        throw new RuntimeException('Duplicate confirmations found.');
    }
    echo "Duplicate confirmed slot groups: 0\n";
} finally {
    if (DB::transactionLevel()) {
        DB::rollBack();
    }
    foreach (array_merge($clients, $servers) as $process) {
        $process->stop(1);
    }
    // Delete only the temporary fixtures created by this run.
    DB::table('bookings')->whereIn('slot_id', $slots)->delete();
    DB::table('slots')->whereIn('id', $slots)->delete();
    $court?->delete();
    foreach ($users as $user) {
        $user->tokens()->delete();
        $user->delete();
    }
}
