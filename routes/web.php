<?php

declare(strict_types=1);

use App\Http\Controllers\SwitchLocaleController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin');

Route::get('/locale/{locale}', SwitchLocaleController::class)->name('locale.switch');
