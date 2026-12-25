<?php

// One request to the application in a process of its own, see RaceTest.
// php tests/worker.php <folder> <number> <method> <uri> <token> <json>

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;

[, $folder, $number, $method, $uri, $token, $json] = $argv;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();
$app['db']->connection()->getPdo();

touch("$folder/ready-$number");
while (! file_exists("$folder/go")) {
    usleep(200);
}

echo $kernel->handle(Request::create($uri, $method, server: [
    'HTTP_AUTHORIZATION' => "Bearer $token",
    'CONTENT_TYPE' => 'application/json',
], content: $json))->getStatusCode();
