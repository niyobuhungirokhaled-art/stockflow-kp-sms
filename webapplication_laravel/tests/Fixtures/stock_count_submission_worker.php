<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// Isolated PHPUnit worker. Accept test credentials through stdin only.
require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$input = json_decode(trim(fgets(STDIN)), true, 512, JSON_THROW_ON_ERROR);
if (! preg_match('~^'.preg_quote(sys_get_temp_dir(), '~').'/count_test_[a-zA-Z0-9]+$~', $input['database'])) {
    exit(2);
}
config(['app.env' => 'testing', 'database.default' => 'sqlite', 'database.connections.sqlite.database' => $input['database'], 'cache.default' => 'array', 'session.driver' => 'array']);
DB::purge('sqlite');
DB::statement('PRAGMA foreign_keys = ON');
DB::statement('PRAGMA busy_timeout = 5000');
echo "ready\n";
fflush(STDOUT);
if (trim(fgets(STDIN)) !== 'go') {
    exit(3);
}
$request = Request::create($input['url'], 'POST', [], [], [], [
    'HTTP_ACCEPT' => 'application/json', 'CONTENT_TYPE' => 'application/json',
    'HTTP_AUTHORIZATION' => 'Bearer '.$input['token'],
], json_encode($input['payload'], JSON_THROW_ON_ERROR));
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$response = $kernel->handle($request);
echo json_encode(['status' => $response->getStatusCode(), 'body' => json_decode($response->getContent(), true)], JSON_THROW_ON_ERROR);
$kernel->terminate($request, $response);
