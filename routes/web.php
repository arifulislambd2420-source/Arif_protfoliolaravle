<?php

use App\Http\Controllers\Admin\AccountController;
use App\Http\Controllers\Admin\ActivityController;
use App\Http\Controllers\Admin\AdminController as A;
use App\Http\Controllers\Admin\AdminsController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\BackupController;
use App\Http\Controllers\Admin\ContentController;
use App\Http\Controllers\Admin\EditorController;
use App\Http\Controllers\Admin\ImportController;
use App\Http\Controllers\Admin\InboxSettingsController;
use App\Http\Controllers\Admin\LeadsController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\RedirectsController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\FormController;
use App\Http\Controllers\SeoController;
use App\Models\FormSubmission;
use App\Http\Controllers\PageController as P;
use App\Http\Controllers\TrackController;
use Illuminate\Support\Facades\Route;

Route::middleware('track')->group(function () {
    Route::get('/', [P::class, 'page'])->defaults('page', 'home')->name('home');
    foreach (['about' => 'about', 'services' => 'services', 'projects' => 'projects', 'case-studies' => 'cases',
        'products' => 'products', 'reviews' => 'reviews', 'blog' => 'blog'] as $url => $view) {
        Route::get($url, [P::class, 'page'])->defaults('page', $view);
    }
    Route::get('/courses', [P::class, 'courses']);
    Route::get('/courses/{course:slug}', [P::class, 'course']);
    Route::get('/videos', [P::class, 'videos']);
    Route::get('/blog/{post:slug}', [P::class, 'post']);
    Route::get('/f/{form:slug}', [P::class, 'form']);
});
Route::get('/sitemap.xml', [SeoController::class, 'sitemap']);
Route::get('/robots.txt', [SeoController::class, 'robots']);
Route::post('/f/{form:slug}', [FormController::class, 'submit'])->middleware('throttle:10,1')->name('form.submit');
Route::post('/t', [TrackController::class, 'store'])->middleware('throttle:60,1');

Route::model('lead', FormSubmission::class);

Route::get('/admin/login', [AuthController::class, 'show'])->name('login');
Route::post('/admin/login', [AuthController::class, 'login'])->middleware('throttle:6,1');
Route::get('/admin/2fa', [AuthController::class, 'challenge']);
Route::post('/admin/2fa', [AuthController::class, 'verify'])->middleware('throttle:8,1');
Route::post('/admin/logout', [AuthController::class, 'logout']);

Route::prefix('admin')->middleware(['auth', 'admin.access'])->group(function () {
    Route::get('/', [A::class, 'dashboard']);
    Route::get('/settings', [SettingsController::class, 'show']);
    Route::post('/settings', [SettingsController::class, 'save']);
    Route::post('/settings/test-meta', [SettingsController::class, 'testMeta'])->middleware('throttle:6,1');
    Route::post('/settings/test-ga4', [SettingsController::class, 'testGa4'])->middleware('throttle:6,1');
    // backup & restore (Super Admin only: "backup" is not in AdminAccess::MAP)
    Route::get('/backup', [BackupController::class, 'index']);
    Route::post('/backup', [BackupController::class, 'create']);
    Route::post('/backup/upload', [BackupController::class, 'upload'])->middleware('throttle:10,1');
    Route::get('/backup/download/{name}', [BackupController::class, 'download']);
    Route::get('/backup/restore/{name}', [BackupController::class, 'restoreForm']);
    Route::post('/backup/restore/{name}', [BackupController::class, 'restore'])->middleware('throttle:6,1');
    Route::delete('/backup/{name}', [BackupController::class, 'destroy']);
    // import from the old site (Super Admin only: "import" is not in AdminAccess::MAP)
    Route::get('/import', [ImportController::class, 'index']);
    Route::get('/import/sample/{type}', [ImportController::class, 'sample']);
    Route::post('/import/check', [ImportController::class, 'check'])->middleware('throttle:20,1');
    Route::post('/import/run', [ImportController::class, 'run'])->middleware('throttle:10,1');
    Route::get('/redirects', [RedirectsController::class, 'index']);
    Route::post('/redirects', [RedirectsController::class, 'store']);
    Route::delete('/redirects/missing/clear', [RedirectsController::class, 'clearMissing']);
    Route::delete('/redirects/missing/{missing}', [RedirectsController::class, 'dismiss']);
    Route::put('/redirects/{redirect}', [RedirectsController::class, 'update']);
    Route::delete('/redirects/{redirect}', [RedirectsController::class, 'destroy']);
    Route::get('/editor', [EditorController::class, 'index']);
    Route::post('/editor/save', [EditorController::class, 'save']);
    Route::get('/editor/versions', [EditorController::class, 'versions']);
    Route::post('/editor/restore/{version}', [EditorController::class, 'restore']);
    Route::get('/search', [A::class, 'search']);

    // my account + 2-step
    Route::get('/account', [AccountController::class, 'show']);
    Route::post('/account/profile', [AccountController::class, 'profile']);
    Route::post('/account/password', [AccountController::class, 'password'])->middleware('throttle:6,1');
    Route::post('/account/2fa/start', [AccountController::class, 'twoFactorStart']);
    Route::post('/account/2fa/cancel', [AccountController::class, 'twoFactorCancel']);
    Route::post('/account/2fa/confirm', [AccountController::class, 'twoFactorConfirm'])->middleware('throttle:8,1');
    Route::post('/account/2fa/disable', [AccountController::class, 'twoFactorDisable'])->middleware('throttle:6,1');
    Route::post('/account/2fa/recovery', [AccountController::class, 'recoveryCodes'])->middleware('throttle:6,1');

    // admins & roles, activity
    Route::get('/admins', [AdminsController::class, 'index']);
    Route::get('/admins/create', [AdminsController::class, 'create']);
    Route::post('/admins', [AdminsController::class, 'store']);
    Route::get('/admins/{user}/edit', [AdminsController::class, 'edit']);
    Route::put('/admins/{user}', [AdminsController::class, 'update']);
    Route::delete('/admins/{user}', [AdminsController::class, 'destroy']);
    Route::post('/admins/{user}/reset-2fa', [AdminsController::class, 'reset2fa']);
    Route::get('/activity', [ActivityController::class, 'index']);

    // leads (inbox)
    Route::get('/submissions', fn () => redirect('/admin/leads'));
    Route::get('/notifications', [LeadsController::class, 'bell']);
    Route::get('/leads', [LeadsController::class, 'index']);
    Route::get('/leads/export', [LeadsController::class, 'export']);
    Route::post('/leads/bulk', [LeadsController::class, 'bulk']);
    Route::get('/leads/{lead}', [LeadsController::class, 'show']);
    Route::put('/leads/{lead}', [LeadsController::class, 'update']);
    Route::post('/leads/{lead}/note', [LeadsController::class, 'addNote']);
    Route::post('/leads/{lead}/block', [LeadsController::class, 'block']);
    Route::delete('/leads/{lead}', [LeadsController::class, 'destroy']);
    Route::get('/inbox-settings', [InboxSettingsController::class, 'show']);
    Route::post('/inbox-settings', [InboxSettingsController::class, 'save']);
    Route::post('/inbox-settings/block', [InboxSettingsController::class, 'addBlock']);
    Route::delete('/inbox-settings/block/{entry}', [InboxSettingsController::class, 'removeBlock']);
    Route::post('/inbox-settings/spam/empty', [InboxSettingsController::class, 'emptySpam']);
    Route::post('/inbox-settings/test-webhook', [InboxSettingsController::class, 'testWebhook']);
    Route::post('/inbox-settings/test-email', [InboxSettingsController::class, 'testEmail']);

    Route::get('/media', [MediaController::class, 'index']);
    Route::get('/media/json', [MediaController::class, 'list']);
    Route::post('/media', [MediaController::class, 'upload']);
    Route::post('/media/link', [MediaController::class, 'link']);
    Route::post('/media/scan', [MediaController::class, 'scan']);
    Route::post('/media/bulk-delete', [MediaController::class, 'bulkDelete']);
    Route::get('/media/{media}/usage', [MediaController::class, 'usageOf']);
    Route::put('/media/{media}', [MediaController::class, 'update']);
    Route::delete('/media/{media}', [MediaController::class, 'destroy']);
    Route::post('/inline', [A::class, 'inline']);
    Route::post('/inline/image', [A::class, 'inlineImage']);
    Route::get('/contents', [A::class, 'contents']);
    Route::delete('/contents/{content}', [A::class, 'resetContent']);
    Route::get('/forms/{form}/submissions', [A::class, 'submissions']);
    Route::get('/forms/{form}/export', [A::class, 'export']);
    // content resources: posts, courses, videos, forms
    Route::get('/{res}', [ContentController::class, 'index']);
    Route::get('/{res}/create', [ContentController::class, 'edit']);
    Route::post('/{res}', [ContentController::class, 'save']);
    Route::post('/{res}/reorder', [ContentController::class, 'reorder']);
    Route::post('/{res}/bulk', [ContentController::class, 'bulk']);
    Route::get('/{res}/{id}/edit', [ContentController::class, 'edit']);
    Route::put('/{res}/{id}', [ContentController::class, 'save']);
    Route::delete('/{res}/{id}', [ContentController::class, 'destroy']);
    Route::post('/{res}/{id}/duplicate', [ContentController::class, 'duplicate']);
    Route::post('/{res}/{id}/restore/{rev}', [ContentController::class, 'restore']);
});
