<?php

use Illuminate\Support\Facades\Route;

Route::view('/login', 'welcome')->name('login');

Route::view('/{path?}', 'welcome')
    ->where('path', '^(?!api(?:/|$)|up$).*$')
    ->middleware('auth:web');
