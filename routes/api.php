<?php

use Illuminate\Http\Request;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

use App\Http\Controllers\Api\ApplicationController;
use App\Http\Controllers\Api\JobPostingController;
use Illuminate\Support\Facades\Route;

Route::get('/jobs', [JobPostingController::class, 'index']);
Route::post('/jobs', [JobPostingController::class, 'store']);
Route::get('/jobs/{jobPosting}', [JobPostingController::class, 'show']);

Route::post('/applications', [ApplicationController::class, 'store']);

use App\Http\Controllers\AuthController;

Route::post('/login', [AuthController::class, 'login']);