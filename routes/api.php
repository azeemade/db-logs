<?php

use Illuminate\Support\Facades\Route;
use Azeemade\DbLogs\Http\Controllers\DashboardController;

Route::post('/logs', 'DashboardController@apiLogs');
Route::delete('/logs', 'DashboardController@clear');
