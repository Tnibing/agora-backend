<?php

use App\Http\Middleware\EnsureUserIsAdmin;
use Illuminate\Support\Facades\Route;

// --------------------------
// Custom Backpack Routes
// --------------------------
// This route file is loaded automatically by Backpack\CRUD.
// Routes you generate using Backpack\Generators will be placed here.

Route::group([
    'prefix' => config('backpack.base.route_prefix', 'admin'),
    'middleware' => array_merge(
        (array) config('backpack.base.web_middleware', 'web'),
        (array) config('backpack.base.middleware_key', 'admin')
    ),
    'namespace' => 'App\Http\Controllers\Admin',
], function () { // custom admin routes

    // Admins and editors. Editors only see their own articles and the
    // comments on them (enforced in each CrudController).
    Route::crud('article', 'ArticleCrudController');
    Route::crud('comment', 'CommentCrudController');

    // Admins only.
    Route::middleware(EnsureUserIsAdmin::class)->group(function () {
        Route::crud('user', 'UserCrudController');
        Route::crud('tag', 'TagCrudController');
        Route::crud('user-delete-request', 'UserDeleteRequestCrudController');
    });
}); // this should be the absolute last line of this file

/**
 * DO NOT ADD ANYTHING HERE.
 */
