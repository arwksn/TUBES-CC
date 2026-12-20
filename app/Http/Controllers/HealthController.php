<?php

namespace App\Http\Controllers;

use App\Support\ServerIdentity;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

class HealthController extends Controller
{
    /**
     * Handle load balancer health check requests without authentication or redirects.
     */
    public function __invoke(): JsonResponse
    {
        $payload = [
            'status' => 'ok',
            'server' => ServerIdentity::name(),
            'database' => 'connected',
            'media_disk' => ServerIdentity::mediaDisk(),
            'timestamp' => now()->toIso8601String(),
        ];

        try {
            DB::connection()->getPdo();

            return response()->json($payload, 200);
        } catch (Throwable $exception) {
            report($exception);

            $payload['status'] = 'error';
            $payload['database'] = 'disconnected';

            return response()->json($payload, 503);
        }
    }
}
