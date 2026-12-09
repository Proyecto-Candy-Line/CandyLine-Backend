<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\RoleController;
use Illuminate\Support\Facades\Route;

// Rutas públicas
Route::post('/login', [AuthController::class, 'login']);
Route::get('/health', fn () => response()->json(['status' => 'ok']));

// Rutas que requieren autenticación
Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth:sanctum');
Route::get('/me', [AuthController::class, 'me'])
    ->middleware('auth:sanctum');

// Usuarios: solo administradores
Route::get('/users', [UserController::class, 'index'])
    ->middleware(['auth:sanctum', 'role:administrador'])
    ->name('users.index');
Route::post('/users', [UserController::class, 'store'])
    ->middleware(['auth:sanctum', 'role:administrador'])
    ->name('users.store');
Route::get('/users/{user}', [UserController::class, 'show'])
    ->middleware(['auth:sanctum', 'role:administrador'])
    ->name('users.show');
Route::match(['put', 'patch'], '/users/{user}', [UserController::class, 'update'])
    ->middleware(['auth:sanctum', 'role:administrador'])
    ->name('users.update');
Route::delete('/users/{user}', [UserController::class, 'destroy'])
    ->middleware(['auth:sanctum', 'role:administrador'])
    ->name('users.destroy');

// Roles: solo administradores
Route::get('/roles', [RoleController::class, 'index'])
    ->middleware(['auth:sanctum', 'role:administrador'])
    ->name('roles.index');
Route::post('/roles', [RoleController::class, 'store'])
    ->middleware(['auth:sanctum', 'role:administrador'])
    ->name('roles.store');
Route::get('/roles/{role}', [RoleController::class, 'show'])
    ->middleware(['auth:sanctum', 'role:administrador'])
    ->name('roles.show');
Route::match(['put', 'patch'], '/roles/{role}', [RoleController::class, 'update'])
    ->middleware(['auth:sanctum', 'role:administrador'])
    ->name('roles.update');
Route::delete('/roles/{role}', [RoleController::class, 'destroy'])
    ->middleware(['auth:sanctum', 'role:administrador'])
    ->name('roles.destroy');

// Categorías: administradores y vendedores pueden consultar
Route::get('/categories', [CategoryController::class, 'index'])
    ->middleware(['auth:sanctum', 'role:administrador,vendedor'])
    ->name('categories.index');
Route::get('/categories/{category}', [CategoryController::class, 'show'])
    ->middleware(['auth:sanctum', 'role:administrador,vendedor'])
    ->name('categories.show');

// Categorías: solo administradores pueden modificar
Route::post('/categories', [CategoryController::class, 'store'])
    ->middleware(['auth:sanctum', 'role:administrador'])
    ->name('categories.store');
Route::match(['put', 'patch'], '/categories/{category}', [CategoryController::class, 'update'])
    ->middleware(['auth:sanctum', 'role:administrador'])
    ->name('categories.update');
Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])
    ->middleware(['auth:sanctum', 'role:administrador'])
    ->name('categories.destroy');
