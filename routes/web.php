<?php

use Illuminate\Support\Facades\Route;

//Route::get('/', function () {
//    return view('welcome');
//});
if (!Route::has('login')) {
    Route::redirect('/login/redirect', '/login')
        ->name('login');
}
