<?php

use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\ServiceAdminController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ServiceController;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::get('/ping', fn () => response()->json(['status' => 'ok']));
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/internet', [ServiceController::class, 'internet'])->name('internet');
Route::get('/tv', [ServiceController::class, 'tv'])->name('tv');
Route::get('/mobile', [ServiceController::class, 'mobile'])->name('mobile');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [ProfileController::class, 'index'])->name('dashboard');
    Route::redirect('/client/dashboard', '/dashboard');
    Route::redirect('/operator/dashboard', '/dashboard');
    Route::redirect('/admin/dashboard', '/dashboard')->middleware('role:'.User::ROLE_ADMIN);

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::redirect('/profile/edit', '/profile');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::get('/profile/services', [ProfileController::class, 'services'])->name('profile.services');
    Route::get('/profile/invoices', [ProfileController::class, 'invoices'])->name('profile.invoices');

    Route::get('/services/{id}/connect', [ServiceController::class, 'showConnectForm'])->name('services.connect');
    Route::post('/services/{id}/subscribe', [ServiceController::class, 'subscribe'])->name('services.subscribe');
    Route::delete('/service-disconnect/{id}', [ServiceController::class, 'disconnect'])->name('service.disconnect');

    Route::get('/invoice/{id}', [InvoiceController::class, 'show'])->name('invoice.show');
    Route::delete('/invoice/{id}/disconnect', [InvoiceController::class, 'disconnect'])->name('invoice.disconnect');

    Route::prefix('chat')->name('chat.')->group(function () {
        Route::post('/create', [ChatController::class, 'createRequest'])->name('create');
        Route::get('/{request_id}/messages', [ChatController::class, 'getMessages'])->whereNumber('request_id')->name('messages');
        Route::post('/{request_id}/send', [ChatController::class, 'sendMessage'])->whereNumber('request_id')->name('send');
        Route::get('/requests', [ChatController::class, 'listRequests'])
            ->middleware('role:'.User::ROLE_ADMIN.','.User::ROLE_OPERATOR)->name('requests');
    });
});

Route::middleware(['auth', 'role:'.User::ROLE_ADMIN])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/services', [HomeController::class, 'index'])->name('home');
    Route::get('/services/create', [ServiceAdminController::class, 'create'])->name('services.create');
    Route::post('/services', [ServiceAdminController::class, 'store'])->name('services.store');
    Route::get('/services/{id}/edit', [ServiceAdminController::class, 'edit'])->name('services.edit');
    Route::put('/services/{id}', [ServiceAdminController::class, 'update'])->name('services.update');
    Route::delete('/services/{id}', [ServiceAdminController::class, 'destroy'])->name('services.destroy');

    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::get('/users/{id}/edit', [UserController::class, 'edit'])->name('users.edit');
    Route::put('/users/{id}', [UserController::class, 'update'])->name('users.update');
    Route::delete('/users/{id}', [UserController::class, 'destroy'])->name('users.destroy');
    Route::get('/users/{id}/tariffs', [UserController::class, 'userTariffs'])->name('users.tariffs');

    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/network', [ReportController::class, 'networkEquipment'])->name('network');
        Route::get('/network/pdf', [ReportController::class, 'networkEquipmentPdf'])->name('network.pdf');
        Route::get('/services', [ReportController::class, 'connectedServices'])->name('services');
        Route::get('/services/pdf', [ReportController::class, 'connectedServicesPdf'])->name('services.pdf');
        Route::get('/network/{id}/edit', [ReportController::class, 'editNetwork'])->name('network.edit');
        Route::put('/network/{id}', [ReportController::class, 'updateNetwork'])->name('network.update');
        Route::delete('/network/{mac}', [ReportController::class, 'destroy'])->name('network.destroy');
        Route::get('/service/{id}/edit', [ReportController::class, 'editService'])->name('service.edit');
        Route::put('/service/{id}', [ReportController::class, 'updateService'])->name('service.update');
        Route::delete('/service/{id}', [ReportController::class, 'destroyService'])->name('service.destroy');
    });
});

require __DIR__.'/auth.php';
