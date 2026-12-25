<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $broken = array_keys(array_filter([
            'database' => $this->fails(fn () => DB::select('select 1')),
            'cache' => $this->fails(function () {
                Cache::put('health', 'ok', 10);
                throw_unless(Cache::get('health') === 'ok', 'The cache does not keep what it is given.');
            }),
        ]));

        return $broken
            ? $this->error(__('api.status.503'), 503, array_fill_keys($broken, ['unreachable']))
            : $this->success(['status' => 'ok']);
    }

    /** The reason goes to the log, not to the visitor. */
    private function fails(callable $check): bool
    {
        try {
            $check();

            return false;
        } catch (Throwable $e) {
            report($e);

            return true;
        }
    }
}
