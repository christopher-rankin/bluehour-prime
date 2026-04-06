<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\GalleryController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ImageController;
use App\Http\Controllers\LibraryController;
use App\Http\Controllers\UploadController;
use App\Models\Gallery;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::redirect('/galleries', '/archives', 301);
Route::get('/archives', [GalleryController::class, 'index'])->name('galleries.index');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
    Route::get('/csrf-token', [AuthController::class, 'csrfToken'])->name('csrf.token');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.submit');
});

Route::get('/session/expired', [AuthController::class, 'sessionExpired'])->name('session.expired');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::get('/g/{gallery:slug}', [GalleryController::class, 'show'])->name('galleries.show');
Route::get('/g/{gallery:slug}/preview', [GalleryController::class, 'preview'])->name('galleries.preview');
Route::get('/g/{gallery:slug}/image/{image}/{variant}', [ImageController::class, 'variant'])
    ->whereIn('variant', ['thumb', 'display'])
    ->name('images.variant');
Route::get('/users/{user}/avatar', [AccountController::class, 'avatar'])->name('users.avatar');
Route::get('/theme-images/{themeImage}', [AccountController::class, 'themeImage'])->name('theme.image');
Route::get('/g/{gallery:slug}/image/{image}/download', [ImageController::class, 'download'])->name('images.download');
Route::get('/g/{gallery:slug}/image/{image}', [ImageController::class, 'show'])->name('images.show');
Route::post('/g/{gallery:slug}/image/{image}/vote', [ImageController::class, 'vote'])->name('images.vote');

Route::middleware('auth')->group(function (): void {
    Route::post('/session/activity', [AuthController::class, 'sessionActivity'])->name('session.activity');
    Route::get('/home/stats', [HomeController::class, 'stats'])->name('home.stats');
    Route::get('/home/widgets/{type}', [HomeController::class, 'widget'])->name('home.widget');
    Route::get('/home/widget-instances/{widgetId}', [HomeController::class, 'widgetInstance'])->name('home.widget.instance');
    Route::put('/home/widgets/{widgetId}/settings', [HomeController::class, 'updateWidgetSettings'])->name('home.widget.settings');
    Route::put('/home/layout', [HomeController::class, 'updateLayout'])->name('home.layout.update');
    Route::get('/archives/widgets/{type}', [GalleryController::class, 'widget'])->name('galleries.widget');
    Route::get('/archives/widget-instances/{widgetId}', [GalleryController::class, 'widgetInstance'])->name('galleries.widget.instance');
    Route::put('/archives/widgets/{widgetId}/settings', [GalleryController::class, 'updateWidgetSettings'])->name('galleries.widget.settings');
    Route::put('/archives/layout', [GalleryController::class, 'updateLayout'])->name('galleries.layout.update');
    Route::view('/expeditions', 'expeditions.index')->name('expeditions.index');
    Route::view('/logbook', 'logbook.index')->name('logbook.index');
    Route::view('/observations', 'observations.index')->name('observations.index');

    Route::get('/account', [AccountController::class, 'edit'])->name('account.edit');
    Route::put('/account', [AccountController::class, 'update'])->name('account.update');
    Route::put('/account/theme', [AccountController::class, 'updateTheme'])->name('account.theme');
    Route::put('/account/background-preference', [AccountController::class, 'updateBackgroundPreference'])->name('account.background.preference');
    Route::get('/account/background-gallery-images', [AccountController::class, 'backgroundGalleryImages'])->name('account.background.gallery-images');
    Route::get('/account/background-image', [AccountController::class, 'backgroundImage'])->name('account.background-image');
    Route::get('/theme-background-assets/{asset}/image', [AccountController::class, 'themeBackgroundImage'])->name('theme.background-image');

    Route::redirect('/galleries/create', '/archives/create', 301);
    Route::get('/archives/create', [GalleryController::class, 'create'])->name('galleries.create');
    Route::post('/archives', [GalleryController::class, 'store'])->name('galleries.store');
    Route::get('/galleries/{gallery}/edit', fn (Gallery $gallery) => redirect()->route('galleries.edit', $gallery, 301));
    Route::get('/archives/{gallery}/edit', [GalleryController::class, 'edit'])->name('galleries.edit');
    Route::put('/galleries/{gallery}', [GalleryController::class, 'update']);
    Route::put('/archives/{gallery}', [GalleryController::class, 'update'])->name('galleries.update');
    Route::delete('/galleries/{gallery}', [GalleryController::class, 'destroy']);
    Route::delete('/archives/{gallery}', [GalleryController::class, 'destroy'])->name('galleries.destroy');
    Route::post('/archives/{gallery}/favorite', [GalleryController::class, 'favorite'])->name('galleries.favorite');
    Route::delete('/archives/{gallery}/favorite', [GalleryController::class, 'unfavorite'])->name('galleries.unfavorite');

    Route::get('/upload', [UploadController::class, 'create'])->name('upload.create');
    Route::post('/upload', [UploadController::class, 'store'])->name('upload.store');
    Route::post('/upload/quick', [UploadController::class, 'quickStore'])->name('upload.quick');
    Route::post('/upload/quick/apply', [UploadController::class, 'quickApply'])->name('upload.quick.apply');
    Route::post('/upload/quick/cancel', [UploadController::class, 'quickCancel'])->name('upload.quick.cancel');
    Route::post('/upload/quick/drafts/{draft}/discard', [UploadController::class, 'quickDiscardDraft'])->name('upload.quick.draft.discard');
    Route::get('/upload/quick/drafts/{draft}/thumb', [UploadController::class, 'quickDraftThumb'])->name('upload.quick.draft.thumb');

    Route::get('/library', [LibraryController::class, 'index'])->name('library.index');
    Route::get('/library/widgets/{type}', [LibraryController::class, 'widget'])->name('library.widget');
    Route::get('/library/widget-instances/{widgetId}', [LibraryController::class, 'widgetInstance'])->name('library.widget.instance');
    Route::put('/library/widgets/{widgetId}/settings', [LibraryController::class, 'updateWidgetSettings'])->name('library.widget.settings');
    Route::put('/library/layout', [LibraryController::class, 'updateLayout'])->name('library.layout.update');
    Route::post('/library/workspaces', [LibraryController::class, 'saveWorkspace'])->name('library.workspaces.store');
    Route::post('/library/workspaces/{workspace}/activate', [LibraryController::class, 'activateWorkspace'])->name('library.workspaces.activate');
    Route::put('/library/workspaces/context', [LibraryController::class, 'updateWorkspaceContext'])->name('library.workspaces.context');
    Route::get('/library/recycle-bin', [LibraryController::class, 'recycleBin'])->name('library.recycle-bin');
    Route::get('/library/system-images', [LibraryController::class, 'systemImages'])->middleware('admin')->name('library.system-images');
    Route::post('/library/recycle-bin/empty', [LibraryController::class, 'emptyRecycleBin'])->name('library.recycle-bin.empty');
    Route::post('/library/recycle-bin/images/{image}/restore', [LibraryController::class, 'restore'])->name('library.images.restore');
    Route::get('/library/recycle-bin/images/{image}/thumb', [LibraryController::class, 'recycleBinThumb'])->name('library.recycle-bin.images.thumb');
    Route::get('/library/images/{image}/thumb', [LibraryController::class, 'thumb'])->name('library.images.thumb');
    Route::get('/library/images/{image}/display', [LibraryController::class, 'display'])->name('library.images.display');
    Route::get('/library/images/{image}/download', [LibraryController::class, 'download'])->name('library.images.download');
    Route::get('/library/images/{image}/convert', [LibraryController::class, 'convert'])->name('library.images.convert');
    Route::get('/library/images/{image}/metadata', [LibraryController::class, 'metadata'])->name('library.images.metadata.show');
    Route::put('/library/images/{image}/metadata', [LibraryController::class, 'updateMetadata'])->name('library.images.metadata.update');
    Route::get('/library/images/{image}/galleries', [LibraryController::class, 'editGalleries'])->name('library.images.galleries.edit');
    Route::post('/library/images/{image}/galleries', [LibraryController::class, 'updateGalleries'])->name('library.images.galleries.update');
    Route::put('/library/images/{image}/name', [LibraryController::class, 'rename'])->name('library.images.rename');
    Route::delete('/library/images/{image}', [LibraryController::class, 'destroy'])->name('library.images.destroy');

    Route::post('/g/{gallery:slug}/image/{image}/comments', [ImageController::class, 'comment'])->name('images.comment');
    Route::post('/g/{gallery:slug}/image/{image}/star', [ImageController::class, 'star'])->name('images.star');
    Route::post('/g/{gallery:slug}/image/{image}/favorite', [ImageController::class, 'favorite'])->name('images.favorite');
    Route::delete('/g/{gallery:slug}/image/{image}/favorite', [ImageController::class, 'unfavorite'])->name('images.unfavorite');
    Route::post('/g/{gallery:slug}/image/{image}/tags', [ImageController::class, 'addTag'])->name('images.tags.store');
    Route::delete('/g/{gallery:slug}/image/{image}/tags/{tag}', [ImageController::class, 'removeTag'])->name('images.tags.destroy');
});

Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function (): void {
    Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/users', [AdminController::class, 'users'])->name('users');
    Route::get('/users/create', [AdminController::class, 'createUser'])->name('users.create');
    Route::post('/users', [AdminController::class, 'storeUser'])->name('users.store');
    Route::get('/users/{user}/edit', [AdminController::class, 'editUser'])->name('users.edit');
    Route::put('/users/{user}', [AdminController::class, 'updateUser'])->name('users.update');
    Route::post('/users/{user}/deactivate', [AdminController::class, 'deactivateUser'])->name('users.deactivate');
    Route::delete('/users/{user}', [AdminController::class, 'destroyUser'])->name('users.destroy');

    Route::get('/galleries', [AdminController::class, 'galleries'])->name('galleries');
    Route::get('/galleries/{gallery}/metadata', [AdminController::class, 'editGalleryMetadata'])->name('galleries.metadata.edit');
    Route::post('/galleries/{gallery}/metadata', [AdminController::class, 'updateGalleryMetadata'])->name('galleries.metadata.update');
    Route::get('/themes', [AdminController::class, 'themes'])->name('themes');
    Route::get('/themes/{theme}/edit', [AdminController::class, 'editTheme'])->name('themes.edit');
    Route::put('/themes/{theme}', [AdminController::class, 'updateTheme'])->name('themes.update');
    Route::post('/themes/{theme}/background-presets', [AdminController::class, 'storeThemeBackgroundPreset'])->name('themes.background-presets.store');
    Route::post('/themes/{theme}/background-assets', [AdminController::class, 'uploadThemeBackgroundAsset'])->name('themes.background-assets.store');
    Route::post('/themes/{theme}/image-set', [AdminController::class, 'uploadThemeImageSet'])->name('themes.image-set.store');
    Route::delete('/themes/{theme}/background-assets/{asset}', [AdminController::class, 'destroyThemeBackgroundAsset'])->name('themes.background-assets.destroy');
    Route::get('/widgets', [AdminController::class, 'widgets'])->name('widgets');
    Route::put('/widgets', [AdminController::class, 'updateWidgets'])->name('widgets.update');
});
