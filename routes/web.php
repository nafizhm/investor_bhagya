<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InvestorController;
use App\Http\Controllers\InterestRecapController;
use App\Http\Controllers\InvestorPortalAuthController;
use App\Http\Controllers\InvestorPortalController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WithdrawalController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'));
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
Route::post('/proyek-aktif', [AuthController::class, 'switchProject'])->middleware('auth')->name('project.switch');
Route::get('/pemodal/login', [InvestorPortalAuthController::class, 'showLogin'])->name('investor-portal.login');
Route::post('/pemodal/login', [InvestorPortalAuthController::class, 'login'])->name('investor-portal.login.post');
Route::middleware('auth:investor')->group(function () {
    Route::get('/pemodal/dashboard', [InvestorPortalController::class, 'dashboard'])->name('investor-portal.dashboard');
    Route::get('/pemodal/detail', [InvestorPortalController::class, 'dailyDetail'])->name('investor-portal.detail');
    Route::get('/pemodal/histori', [InvestorPortalController::class, 'history'])->name('investor-portal.history');
    Route::post('/pemodal/logout', [InvestorPortalAuthController::class, 'logout'])->name('investor-portal.logout');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/api/dashboard/pemodal/{investor}', [DashboardController::class, 'investorTransactions'])->name('dashboard.investor-transactions');
    Route::get('/api/dashboard/pemodal/{investor}/bunga-harian', [DashboardController::class, 'investorDailyInterest'])->name('dashboard.investor-daily-interest');
    Route::get('/dashboard/investor/{investor}/bunga-harian', [DashboardController::class, 'investorDailyInterestPage'])->name('dashboard.investor-daily-interest.page');
    Route::view('/penerimaan', 'receipts.index')->name('receipts.page');
    Route::view('/penarikan', 'withdrawals.index')->name('withdrawals.page');
    Route::get('/rekap-bunga', [InterestRecapController::class, 'index'])->name('interest-recap.page');
    Route::get('/api/rekap-bunga/notifikasi', [InterestRecapController::class, 'notifications'])->name('interest-recap.notifications');
    Route::get('/api/rekap-bunga/{month}', [InterestRecapController::class, 'detail'])->name('interest-recap.detail');
    Route::get('/api/penarikan', [WithdrawalController::class, 'index'])->name('withdrawals.index');
    Route::get('/api/penarikan-pemodal', [WithdrawalController::class, 'participants'])->name('withdrawals.participants');
    Route::post('/api/penarikan', [WithdrawalController::class, 'store'])->name('withdrawals.store');
    Route::put('/api/penarikan/{withdrawal}', [WithdrawalController::class, 'update'])->name('withdrawals.update');
    Route::delete('/api/penarikan/{withdrawal}', [WithdrawalController::class, 'destroy'])->name('withdrawals.destroy');
    Route::get('/penarikan/{withdrawal}/kwitansi', [WithdrawalController::class, 'pdf'])->name('withdrawals.pdf');
    Route::get('/api/penerimaan', [ReceiptController::class, 'index'])->name('receipts.index');
    Route::get('/api/penerimaan-pemodal', [ReceiptController::class, 'investors'])->name('receipts.investors');
    Route::get('/api/penerimaan-kode/{investor}', [ReceiptController::class, 'investorCodes'])->name('receipts.codes');
    Route::post('/api/penerimaan', [ReceiptController::class, 'store'])->name('receipts.store');
    Route::put('/api/penerimaan/{receipt}', [ReceiptController::class, 'update'])->name('receipts.update');
    Route::delete('/api/penerimaan/{receipt}', [ReceiptController::class, 'destroy'])->name('receipts.destroy');
    Route::get('/penerimaan/{receipt}/kwitansi', [ReceiptController::class, 'pdf'])->name('receipts.pdf');
    Route::view('/pengaturan/pengguna', 'users.index')->name('users.page');
    Route::get('/api/pengguna', [UserController::class, 'index'])->name('users.index');
    Route::post('/api/pengguna', [UserController::class, 'store'])->name('users.store');
    Route::put('/api/pengguna/{user}', [UserController::class, 'update'])->name('users.update');
    Route::delete('/api/pengguna/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    Route::view('/master-data/proyek', 'projects.index')->name('projects.page');
    Route::get('/api/proyek', [ProjectController::class, 'index'])->name('projects.index');
    Route::post('/api/proyek', [ProjectController::class, 'store'])->name('projects.store');
    Route::put('/api/proyek/{project}', [ProjectController::class, 'update'])->name('projects.update');
    Route::delete('/api/proyek/{project}', [ProjectController::class, 'destroy'])->name('projects.destroy');
    Route::view('/master-data/pemodal', 'investors.index')->name('investors.page');
    Route::get('/api/pemodal', [InvestorController::class, 'index'])->name('investors.index');
    Route::get('/api/pemodal-proyek', [InvestorController::class, 'projects'])->name('investors.projects');
    Route::post('/api/pemodal', [InvestorController::class, 'store'])->name('investors.store');
    Route::put('/api/pemodal/{investor}', [InvestorController::class, 'update'])->name('investors.update');
    Route::delete('/api/pemodal/{investor}', [InvestorController::class, 'destroy'])->name('investors.destroy');
});
