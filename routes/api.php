<?php

use App\Http\Controllers\Api\ArticleController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CommentController;
use App\Http\Controllers\Api\TagController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:60,1')->group(function () {

    Route::prefix('/articles')->group(function () {
        Route::get('/main', [ArticleController::class, 'main']);
        Route::get('/category/{category}', [ArticleController::class, 'indexByCategory']);
        Route::get('/{id}', [ArticleController::class, 'show'])->whereNumber('id');
    });

    Route::get('/tags', [TagController::class, 'index']);

    // Stricter limits against password guessing and mass sign-ups (see AppServiceProvider).
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::post('/user', [UserController::class, 'store'])->middleware('throttle:register');

    Route::middleware(['auth:sanctum'])->group(function () {

        Route::post('/logout', [AuthController::class, 'logout']);

        Route::prefix('/comments')->group(function () {
            Route::post('/', [CommentController::class, 'store']);
            Route::patch('/{id}', [CommentController::class, 'update'])->whereNumber('id');
            Route::delete('/{id}', [CommentController::class, 'destroy'])->whereNumber('id');
        });

        // Only ever the authenticated user's own account: no /user/{id}.
        Route::prefix('/user')->group(function () {
            Route::get('/', [UserController::class, 'me']);
            Route::patch('/', [UserController::class, 'update']);
            Route::get('/delete-request', [UserController::class, 'hasDeleteRequest']);
            Route::post('/delete-request', [UserController::class, 'deleteRequest']);
            Route::delete('/delete-request', [UserController::class, 'cancelDeleteRequest']);
        });
    });
});
