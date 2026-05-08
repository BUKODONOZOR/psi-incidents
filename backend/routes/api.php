<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\IncidentController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::post('/login',    [AuthController::class, 'login'])->middleware('throttle:10,1');
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me',     [AuthController::class, 'me']);
    Route::post('/logout',[AuthController::class, 'logout']);

    Route::get('/dashboard', [DashboardController::class, 'index']);

    // Users management
    Route::get('/users',          [UserController::class, 'index']);
    Route::post('/users',         [UserController::class, 'store']);
    Route::get('/users/assignable',[UserController::class, 'assignable']);
    Route::get('/users/roles',     [UserController::class, 'roles']);
    Route::get('/users/permissions',[UserController::class, 'permissions']);
    Route::get('/users/{user}',   [UserController::class, 'show']);
    Route::put('/users/{user}',   [UserController::class, 'update']);
    Route::delete('/users/{user}',[UserController::class, 'destroy']);
    Route::put('/users/{user}/permissions', [UserController::class, 'syncPermissions']);

    // Incidents
    Route::apiResource('incidents', IncidentController::class);
    Route::get('/incidents/{incident}/audits', [IncidentController::class, 'audits']);
    Route::get('/incidents-export/csv',  [IncidentController::class, 'exportCsv']);
    Route::get('/incidents-export/xlsx', [IncidentController::class, 'exportXlsx']);
});
