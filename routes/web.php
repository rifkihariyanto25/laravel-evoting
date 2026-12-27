<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Web\CandidateController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\RoleController;
use App\Http\Controllers\Web\UserController;
use App\Http\Controllers\Web\VoteController;
use App\Http\Controllers\Web\VoterController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/app/dashboard');

// no_store: di perangkat bersama, tombol kembali tidak boleh menampilkan pilihan orang sebelumnya
Route::group(['prefix' => 'app', 'as' => 'app.', 'middleware' => ['auth', 'cache.headers:no_store;private']], function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/election/open', [DashboardController::class, 'open'])->name('election.open')->middleware('permission:vote-update');
    Route::post('/election/close', [DashboardController::class, 'close'])->name('election.close')->middleware('permission:vote-update');

    Route::get('/vote', [VoteController::class, 'index'])->name('vote');
    Route::post('/vote', [VoteController::class, 'store'])->name('vote.store');

    // tidak perlu mendefinisikan satu satu
    Route::resource('candidate', CandidateController::class)->except('show');
    Route::resource('voter', VoterController::class)->except('show');

    Route::resource('role', RoleController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::resource('user', UserController::class)->except('show');
});

Route::get('/login', [LoginController::class, 'index'])->name('login')->middleware('guest');
Route::post('/login', [LoginController::class, 'store'])->name('login.store')->middleware('throttle:login');

Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
