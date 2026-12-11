<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\ServiceVideoController;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/login', fn () => redirect()->route('admin.login'))->name('login');

Route::get('/', [SiteController::class, 'home'])->name('home');
Route::get('/dich-vu', [SiteController::class, 'services'])->name('services');
Route::get('/dich-vu/{category:slug}', [SiteController::class, 'category'])->name('category');
Route::get('/bai-viet', [SiteController::class, 'events'])->name('events');
Route::get('/bai-viet/{event:slug}', [SiteController::class, 'event'])->name('event');
Route::get('/danh-muc/{category:slug}', fn (Category $category) => redirect()->route('category', $category, 301));

Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/sitemap.xsl', fn () => response()->file(resource_path('seo/sitemap.xsl'), ['Content-Type' => 'application/xml; charset=UTF-8']))->name('sitemap.stylesheet');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest:admin')->group(function () {
        Route::get('/login', [AuthController::class, 'form'])->name('login');
        Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1')->name('login.submit');
    });

    Route::get('/forgot-password', [AuthController::class, 'forgotPasswordForm'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->middleware('throttle:3,10')->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'resetPasswordForm'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:6,1')->name('password.reset.submit');

    Route::middleware('auth:admin')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::post('/account/email', [AuthController::class, 'updateEmail'])->name('account.email.update');
        Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');

        Route::get('/events', [AdminController::class, 'events'])->name('events');
        Route::get('/events/create', [AdminController::class, 'eventForm'])->name('events.create');
        Route::get('/events/{event}/edit', [AdminController::class, 'eventForm'])->name('events.edit');
        Route::post('/events/{event?}', [AdminController::class, 'saveEvent'])
            ->name('events.save')
            ->missing(function (Request $request) {
                return redirect(route('admin.events.create', [], false))
                    ->withErrors(['event' => 'Bài viết đang sửa không còn tồn tại. Nội dung chữ đã được giữ lại để bạn lưu thành bài mới. Vui lòng chọn lại các ảnh cần tải lên.'])
                    ->withInput($request->except(['thumbnail', 'extra_images', 'content_images']));
            });
        Route::delete('/events/{event}/thumbnail', [AdminController::class, 'deleteEventThumbnail'])->name('events.thumbnail.delete');
        Route::delete('/events/{event}', [AdminController::class, 'deleteEvent'])->name('events.delete');
        Route::delete('/images/{image}', [AdminController::class, 'deleteImage'])->name('images.delete');

        Route::post('/categories/seed/defaults', [AdminController::class, 'seedServices'])->name('categories.seed');
        Route::get('/categories/{category}/page', [AdminController::class, 'categoryPage'])->name('categories.page');
        Route::post('/categories/{category}/page', [AdminController::class, 'saveCategoryPage'])->name('categories.page.save');
        Route::delete('/categories/{category}/page/images/{field}', [AdminController::class, 'deleteCategoryPageImage'])->name('categories.page.images.delete');
        Route::delete('/category-content-blocks/{block}/image', [AdminController::class, 'deleteCategoryBlockImage'])->name('category-content-blocks.image.delete');
        Route::delete('/category-page-images/{image}', [AdminController::class, 'deleteCategoryGalleryImage'])->name('category-page-images.delete');
        Route::get('/categories/{edit?}', [AdminController::class, 'categories'])->name('categories');
        Route::post('/categories/{category?}', [AdminController::class, 'saveCategory'])->name('categories.save');
        Route::delete('/categories/{category}', [AdminController::class, 'deleteCategory'])->name('categories.delete');

        Route::get('/settings/site', [AdminController::class, 'settings'])->name('settings');
        Route::get('/service-videos', [ServiceVideoController::class, 'index'])->name('videos.index');
        Route::post('/service-videos', [ServiceVideoController::class, 'store'])->name('videos.store');
        Route::delete('/service-videos/{video}', [ServiceVideoController::class, 'destroy'])->whereUuid('video')->name('videos.destroy');
        Route::post('/settings/site', [AdminController::class, 'saveSettings'])->name('settings.save');
        Route::post('/settings/site/banner-images', [AdminController::class, 'saveBannerImages'])->name('settings.banner-images.save');
        Route::post('/settings/site/banner-images/order', [AdminController::class, 'reorderBannerImages'])->name('settings.banner-images.order');
        Route::delete('/settings/site/banner-images/{banner}', [AdminController::class, 'deleteBannerImage'])->whereUuid('banner')->name('settings.banner-images.delete');
    });
});

Route::fallback(fn () => redirect()->route('home'));
