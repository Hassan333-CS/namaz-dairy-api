<?php

use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\NamazDiaryController;
use App\Http\Controllers\API\GalleryController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes — Namaz Diary & Gallery
|--------------------------------------------------------------------------
|
| All routes return JSON. Protected routes require:
|   Authorization: Bearer {token}
|
*/

// ─── Public Routes (No Auth Required) ────────────────────────────────────────
Route::prefix('auth')->group(function () {
    Route::post('/signup', [AuthController::class, 'signup']);
    Route::post('/login',  [AuthController::class, 'login']);
});

// Health check
Route::get('/health', fn() => response()->json([
    'success' => true,
    'message' => 'Namaz Diary API is running.',
    'version' => '1.0.0',
]));

// ─── Protected Routes (Bearer Token Required) ─────────────────────────────────
Route::middleware('auth:sanctum')->group(function () {

    // Auth
    Route::prefix('auth')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/profile', [AuthController::class, 'profile']);
    });

    // Namaz Diary CRUD
    Route::prefix('diary')->group(function () {
        Route::get('/',             [NamazDiaryController::class, 'index']);
        Route::post('/',            [NamazDiaryController::class, 'store']);
        Route::get('/date/{date}',  [NamazDiaryController::class, 'getByDate']);
        Route::get('/{id}',         [NamazDiaryController::class, 'show']);
        Route::put('/{id}',         [NamazDiaryController::class, 'update']);
        Route::delete('/{id}',      [NamazDiaryController::class, 'destroy']);
    });

    // Picture Gallery
    Route::prefix('gallery')->group(function () {
        Route::get('/',        [GalleryController::class, 'index']);
        Route::post('/',       [GalleryController::class, 'store']);
        Route::get('/{id}',    [GalleryController::class, 'show']);
        Route::delete('/{id}', [GalleryController::class, 'destroy']);
    });
});
