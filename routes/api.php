<?php

declare(strict_types=1);

use App\Http\Controllers\Api\TtnWebhookController;
use App\Http\Middleware\LogTtnWebhook;
use App\Http\Middleware\VerifyTtnSecret;
use Illuminate\Support\Facades\Route;

Route::post('lorawan/webhook', TtnWebhookController::class)
    ->middleware([LogTtnWebhook::class, VerifyTtnSecret::class])
    ->name('lorawan.webhook');
