<?php

// Routes for the In-App Help Center and Local Smart Help Assistant.
// Loaded inside the authenticated, active-user group of routes/web.php.

use App\Http\Controllers\HelpCenterController;
use Illuminate\Support\Facades\Route;

Route::prefix('help')->name('help.')->group(function (): void {
    Route::get('/', [HelpCenterController::class, 'index'])->name('index');
    Route::get('/search', [HelpCenterController::class, 'search'])->name('search');
    Route::get('/{slug}', [HelpCenterController::class, 'show'])->where('slug', '[a-z0-9\-]+')->name('show');
});
