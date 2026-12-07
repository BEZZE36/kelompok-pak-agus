<?php

use App\Services\SystemHealthService;
use Illuminate\Support\Facades\Route;

/* |-------------------------------------------------------------------------- | Health Check Routes |-------------------------------------------------------------------------- | /health        → Simple status for uptime monitoring (UptimeRobot) | /health/detail → Detailed diagnostics for debugging |-------------------------------------------------------------------------- */

Route::get('/health', function () {
    $health = app(SystemHealthService::class);
    $status = $health->getSimpleStatus();

    return response()->json($status, $status['status'] === 'ok' ? 200 : 503);
});

Route::get('/health/detail', function () {
    $health = app(SystemHealthService::class);
    $detail = $health->getDetailedStatus();

    $httpStatus = $detail['status'] === 'operational' ? 200 : 503;

    return response()->json($detail, $httpStatus);
})->middleware('throttle:10,1');
