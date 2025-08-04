<?php

use App\Http\Controllers\Admin\NewsCategoryController;
use App\Http\Controllers\Admin\NewsController;
use App\Http\Controllers\Admin\NewsSubcategoryController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\User\PublicNewsController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', [PublicNewsController::class, 'index'])->name('home');

// Route untuk kategori berita
Route::get('/news/category/{category:slug}', [PublicNewsController::class, 'category'])
    ->name('news.category');

// Route untuk detail berita
Route::get('/news/{category:slug}/{subcategory:slug}/{news:slug}', [PublicNewsController::class, 'show'])
    ->name('news.show');

// Route untuk pencarian berita
Route::get('/news/search', [PublicNewsController::class, 'search'])
    ->name('news.search');

// Route untuk berita yang disimpan (perlu login)
Route::middleware('auth')->group(function () {
    Route::get('/news/saved', [PublicNewsController::class, 'saved'])
        ->name('news.saved');

    Route::post('/news/{news}/toggle-save', [PublicNewsController::class, 'toggleSave'])
        ->name('news.toggle-save');
});

// Route khusus admin
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'verified', 'admin'])
    ->group(function () {

        // Dashboard Admin
        Route::get('/dashboard', function () {
            return Inertia::render('admin/dashboard');
        })->name('dashboard');

        // User Management Routes
        Route::prefix('users')->name('users.')->group(function () {
            Route::get('/', [UserController::class, 'index'])->name('index');
            Route::get('/create', [UserController::class, 'create'])->name('create');
            Route::post('/', [UserController::class, 'store'])->name('store');
            Route::get('/{user}', [UserController::class, 'show'])->name('show');
            Route::get('/{user}/edit', [UserController::class, 'edit'])->name('edit');
            Route::put('/{user}', [UserController::class, 'update'])->name('update');
            Route::delete('/{user}', [UserController::class, 'destroy'])->name('destroy');
            Route::post('/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('toggle-status');
        });

        // ADMIN NEWS
    Route::prefix('news/categories')->name('news.categories.')->group(function () {
        Route::get('/', [NewsCategoryController::class, 'index'])->name('index');
        Route::get('/create', [NewsCategoryController::class, 'create'])->name('create');
        Route::post('/', [NewsCategoryController::class, 'store'])->name('store');
        Route::get('/{category}', [NewsCategoryController::class, 'show'])->name('show');
        Route::get('/{category}/edit', [NewsCategoryController::class, 'edit'])->name('edit');
        Route::put('/{category}', [NewsCategoryController::class, 'update'])->name('update');
        Route::delete('/{category}', [NewsCategoryController::class, 'destroy'])->name('destroy');

        // Subcategory Routes within Category
        Route::prefix('{category}/subcategories')->name('subcategories.')->group(function () {
            Route::get('/', [NewsSubcategoryController::class, 'index'])->name('index');
            Route::get('/create', [NewsSubcategoryController::class, 'create'])->name('create');
            Route::post('/', [NewsSubcategoryController::class, 'store'])->name('store');
            Route::get('/{subcategory}', [NewsSubcategoryController::class, 'show'])->name('show');
            Route::get('/{subcategory}/edit', [NewsSubcategoryController::class, 'edit'])->name('edit');
            Route::put('/{subcategory}', [NewsSubcategoryController::class, 'update'])->name('update');
            Route::delete('/{subcategory}', [NewsSubcategoryController::class, 'destroy'])->name('destroy');

            // News Routes within Subcategory
            Route::prefix('{subcategory}/articles')->name('articles.')->group(function () {
                Route::get('/', [NewsController::class, 'index'])->name('index');
                Route::get('/create', [NewsController::class, 'create'])->name('create');
                Route::post('/', [NewsController::class, 'store'])->name('store');
                Route::get('/{news}', [NewsController::class, 'show'])->name('show');
                Route::get('/{news}/edit', [NewsController::class, 'edit'])->name('edit');
                Route::put('/{news}', [NewsController::class, 'update'])->name('update');
                Route::delete('/{news}', [NewsController::class, 'destroy'])->name('destroy');
            });
        });
    });
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
