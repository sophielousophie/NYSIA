<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\DocumentController;
use App\Http\Controllers\Api\V1\ProfileController;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Route;

Route::get('/health', function (): JsonResponse {
    return response()->json(['status' => 'ok', 'application' => config('app.name')]);
})->name('api.health');

Route::prefix('auth')->name('auth.')->group(function (): void {
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:registration')->name('register');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login');
    Route::post('/email/verify', [AuthController::class, 'verifyEmail'])->middleware('throttle:recovery')->name('verify');
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:recovery')->name('forgot');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:recovery')->name('reset');
});

Route::middleware(['auth:sanctum', 'account.active'])->group(function (): void {
    Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
    Route::post('/auth/email/resend', [AuthController::class, 'resendVerification'])->middleware('throttle:verification')->name('auth.resend');
    Route::get('/me', [ProfileController::class, 'show'])->name('profile.show');
    Route::patch('/me', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/me/password', [ProfileController::class, 'password'])->middleware('throttle:password-change')->name('profile.password');

    Route::middleware('account.verified')->group(function (): void {
        Route::get('/documents/{document}/download', [DocumentController::class, 'download'])->name('documents.download');
        Route::apiResource('documents', DocumentController::class);
    });
});
