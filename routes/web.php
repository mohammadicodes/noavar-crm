<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Artisan;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/artisan', function () {
    return Artisan::call('optimize');
});

Route::resource('/user', App\Http\Controllers\UserController::class);

Route::get('/test', 'App\Http\Controllers\UserController@test');

Route::get('logout', 'App\Http\Controllers\UserController@logout')->name('logout');

Route::get('/mainWebsite', 'App\Http\Controllers\HomeController@index')->name('mainWebsite');
