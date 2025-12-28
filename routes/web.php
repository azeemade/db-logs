<?php

use Illuminate\Support\Facades\Route;
use Azeemade\DbLogs\Http\Controllers\DashboardController;

Route::get('/', [DashboardController::class, 'index'])->name('db-logs.index');
Route::get('/{id}', 'DashboardController@show')->name('db-logs.show');
Route::delete('/clear', 'DashboardController@clear')->name('db-logs.clear');
Route::post('/decrypt', 'DashboardController@decrypt')->name('db-logs.decrypt');
Route::post('/authorize', 'DashboardController@authorize')->name('db-logs.authorize');
