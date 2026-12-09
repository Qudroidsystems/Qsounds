<?php

/*
|--------------------------------------------------------------------------
| API routes
|--------------------------------------------------------------------------
| Laravel prefixes every route here with /api. The app API lives in
| routes/api_v1.php under /api/v1.
*/

use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(base_path('routes/api_v1.php'));
