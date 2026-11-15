<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

/** 12.2: {"status":"ok","db":true,"queue_backlog":0,"version":"1.0.0"} (no secrets). */
class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        try {
            DB::connection()->getPdo();
            $db = true;
        } catch (Throwable) {
            $db = false;
        }

        $backlog = null;
        if ($db) {
            try {
                $backlog = (int) DB::table((string) config('queue.connections.database.table', 'jobs'))->count();
            } catch (Throwable) {
                $backlog = null;
            }
        }

        return response()->json([
            'status' => $db ? 'ok' : 'degraded',
            'db' => $db,
            'queue_backlog' => $backlog,
            'version' => (string) config('ss.version', '1.0.0'),
        ], $db ? 200 : 503)->header('Cache-Control', 'no-store');
    }
}
