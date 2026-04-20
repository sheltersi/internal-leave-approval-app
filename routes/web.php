<?php

use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

Route::view('/', 'welcome');

Volt::route('dashboard', 'pages.dashboard')
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::view('profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

// Leave Management Routes
Route::middleware(['auth', 'verified'])->group(function () {
    Volt::route('leave/apply', 'pages.leave.apply')->name('leave.apply');
    Volt::route('leave/my-requests', 'pages.leave.my-requests')->name('leave.my-requests');
    Volt::route('leave/balances', 'pages.leave.balances')->name('leave.balances');
    Volt::route('leave/approvals', 'pages.leave.approvals')->name('leave.approvals');
});

require __DIR__.'/auth.php';
