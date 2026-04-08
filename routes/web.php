<?php

use App\Http\Controllers\ExpenseJobController;
use App\Http\Controllers\ReceiptController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome');
})->name('home');

Route::get('/receipts/upload', function () {
    return Inertia::render('Receipts/Upload');
})->name('receipts.upload');

Route::post('/receipts', ReceiptController::class)->name('receipts.store');

// Expense Jobs
Route::get('/jobs', [ExpenseJobController::class, 'index'])->name('jobs.index');
Route::get('/jobs/{expenseJob}/edit', [ExpenseJobController::class, 'edit'])->name('jobs.edit');

// Delete Receipt
Route::delete('/receipts/{receipt}', [ReceiptController::class, 'destroy'])->name('receipts.destroy');
