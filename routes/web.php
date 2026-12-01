<?php

use Illuminate\Support\Facades\Route;

// Shared-hosting fallback: when the public/storage symlink is missing, Apache passes
// /storage/* requests to Laravel — serve the file straight from storage/app/public.
Route::get('/storage/{path}', function (string $path) {
    $root = realpath(storage_path('app/public'));
    $file = realpath($root . DIRECTORY_SEPARATOR . $path);

    abort_unless($file && str_starts_with($file, $root . DIRECTORY_SEPARATOR) && is_file($file), 404);

    return response()->file($file, ['Cache-Control' => 'public, max-age=31536000, immutable']);
})->where('path', '.*')->name('storage.fallback');

// Public routes (cookie-based localization)
Route::get('/', [\App\Http\Controllers\HomeController::class, 'index'])->name('home');

// Products
Route::get('/products', [\App\Http\Controllers\ProductController::class, 'index'])->name('products.index');
Route::get('/products/{product:slug}', [\App\Http\Controllers\ProductController::class, 'show'])->name('products.show');
Route::get('/compare', [\App\Http\Controllers\ProductController::class, 'compare'])->name('compare');
Route::get('/category/{slug}', [\App\Http\Controllers\ProductController::class, 'category'])->name('products.category');

// Where to Buy / Resellers
Route::get('/where-to-buy', [\App\Http\Controllers\ResellerController::class, 'index'])->name('resellers');

// News / Articles
Route::get('/news', [\App\Http\Controllers\ArticleController::class, 'index'])->name('news.index');
Route::get('/news/{article:slug}', [\App\Http\Controllers\ArticleController::class, 'show'])->name('news.show');

// Support / knowledge base (public, no login)
Route::get('/support', [\App\Http\Controllers\SupportController::class, 'index'])->name('support.index');
Route::get('/support/{article:slug}', [\App\Http\Controllers\SupportController::class, 'show'])->name('support.show');

// Contact
Route::get('/contact', [\App\Http\Controllers\ContactController::class, 'index'])->name('contact');
Route::post('/contact', [\App\Http\Controllers\ContactController::class, 'store'])->middleware('throttle:5,10')->name('contact.store');

// About
Route::get('/about', [\App\Http\Controllers\StaticPageController::class, 'about'])->name('about');

// Locale Switcher
Route::post('/set-locale/{locale}', [\App\Http\Controllers\LocaleController::class, 'setLocale'])
    ->where('locale', 'uz|ru|en')
    ->name('locale.set');

// Crawler files. Apache serves the generated copies in public/ directly; these routes answer
// only while a file has not been generated yet (Admin → SEO files, or `php artisan seo:generate`).
Route::get('/{file}', \App\Http\Controllers\SitemapController::class)
    ->where('file', 'sitemap\.xml|robots\.txt|llms\.txt|llms-full\.txt')
    ->name('seo.file');

// Icon set catalogue (design reference, local only)
if (app()->environment('local')) {
    Route::view('/_icons', 'pages.dev.icons')->name('dev.icons');
}

// Admin authentication
Route::middleware('guest')->group(function () {
    Route::view('/login', 'auth.login')->name('login');
    Route::post('/login', [\App\Http\Controllers\Auth\LoginController::class, 'store'])->middleware('throttle:5,1')->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [\App\Http\Controllers\Auth\LogoutController::class, 'destroy'])->name('logout');
    Route::view('/forgot-password', 'auth.forgot-password')->name('password.request');
    Route::post('/forgot-password', [\App\Http\Controllers\Auth\PasswordResetLinkController::class, 'store'])->name('password.email');
});
