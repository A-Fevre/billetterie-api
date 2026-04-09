<?php

namespace App\Interfaces\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;

class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $db    = $this->checkDatabase();
        $redis = $this->checkRedis();

        $status = ($db && $redis) ? 'healthy' : 'degraded';

        return response()->json([
            'status'   => $status,
            'database' => $db ? 'connected' : 'unavailable',
            'redis'    => $redis ? 'connected' : 'unavailable',
            'uptime'   => (int) (microtime(true) - LARAVEL_START),
            'version'  => config('app.version', '1.0.0'),
        ], $status === 'healthy' ? 200 : 503);
    }

    private function checkDatabase(): bool
    {
        try {
            DB::connection()->getPdo();

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    private function checkRedis(): bool
    {
        try {
            Redis::ping();

            return true;
        } catch (\Throwable) {
            return false;
        }
    }
}
