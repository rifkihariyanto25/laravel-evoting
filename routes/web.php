<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Web\CandidateController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\PasswordController;
use App\Http\Controllers\Web\RoleController;
use App\Http\Controllers\Web\SettingController;
use App\Http\Controllers\Web\TokenController;
use App\Http\Controllers\Web\UserController;
use App\Http\Controllers\Web\VoteController;
use App\Http\Controllers\Web\VoterController;
use App\Http\Controllers\Web\VoterImportController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/app/dashboard');

// no_store: di perangkat bersama, tombol kembali tidak boleh menampilkan pilihan atau token orang sebelumnya
// auth.session: token atau kata sandi yang diganti langsung mengeluarkan sesi yang memakai yang lama
Route::group(['prefix' => 'app', 'as' => 'app.', 'middleware' => ['auth', 'auth.session', 'cache.headers:no_store;private']], function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/election/open', [DashboardController::class, 'open'])->name('election.open')->middleware('permission:vote-update');
    Route::post('/election/close', [DashboardController::class, 'close'])->name('election.close')->middleware('permission:vote-update');

    Route::get('/vote', [VoteController::class, 'index'])->name('vote');
    Route::post('/vote', [VoteController::class, 'store'])->name('vote.store');

    Route::middleware('permission:setting-update')->group(function () {
        Route::get('/setting', [SettingController::class, 'edit'])->name('setting.edit');
        Route::put('/setting', [SettingController::class, 'update'])->name('setting.update');
    });

    Route::get('/password', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('/password', [PasswordController::class, 'update'])->name('password.update');

    Route::middleware('permission:token-create')->group(function () {
        Route::get('/token', [TokenController::class, 'index'])->name('token.index');
        Route::post('/token', [TokenController::class, 'store'])->name('token.store');
    });

    Route::middleware('permission:voter-create')->group(function () {
        Route::get('/voter/import', [VoterImportController::class, 'create'])->name('voter.import');
        Route::post('/voter/import', [VoterImportController::class, 'store'])->name('voter.import.store');
    });

    // tidak perlu mendefinisikan satu satu
    Route::resource('candidate', CandidateController::class)->except('show');
    Route::resource('voter', VoterController::class)->except('show');

    Route::resource('role', RoleController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::resource('user', UserController::class)->except('show');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'index'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store')->middleware('throttle:login');
    Route::get('/login/panitia', [LoginController::class, 'committee'])->name('login.committee');
    Route::post('/login/panitia', [LoginController::class, 'storeCommittee'])->name('login.committee.store')->middleware('throttle:login');
});

Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
