<?php

use Illuminate\Support\Facades\Route;

// The server is used through the API (/api/v1). The admin panel is added here later.
Route::get('/', fn () => response()->json([
    'app'    => config('app.name'),
    'api'    => url('/api/v1'),
    'health' => url('/api/v1/health'),
]));
