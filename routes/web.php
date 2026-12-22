<?php

use App\Livewire\Admin\RoomIndex;
use App\Livewire\Admin\RoomShow;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Livewire\Play\PlayRoom;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', Login::class)->name('login');
    Route::get('/register', Register::class)->name('register');
});

Route::post('/logout', function () {
    Auth::logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();

    return redirect()->route('home');
})->middleware('auth')->name('logout');

// Painel administrativo (PO / Scrum Master)
Route::middleware('auth')->prefix('admin')->group(function () {
    Route::get('/', RoomIndex::class)->name('admin.rooms');
    Route::get('/rooms/{room}', RoomShow::class)->name('admin.rooms.show');
});

// Link público da sala: entra só com o nome
Route::get('/s/{room:token}', PlayRoom::class)->name('play');
