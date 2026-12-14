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

Route::middleware(['track', 'page.on'])->group(function () {
    Route::get('/', [P::class, 'page'])->defaults('page', 'home')->name('home');
    foreach (['about' => 'about', 'services' => 'services', 'projects' => 'projects', 'case-studies' => 'cases',
        'products' => 'products', 'reviews' => 'reviews', 'blog' => 'blog'] as $url => $view) {
        Route::get($url, [P::class, 'page'])->defaults('page', $view);
    }
    foreach (['services' => 'services', 'projects' => 'projects', 'case-studies' => 'cases', 'products' => 'products'] as $url => $type) {
        Route::get($url.'/{slug}', [P::class, 'catalog'])->defaults('type', $type);
    }
    Route::get('/courses', [P::class, 'courses']);
    Route::get('/courses/{course:slug}', [P::class, 'course']);
    Route::get('/videos', [P::class, 'videos']);
    Route::get('/blog/{post:slug}', [P::class, 'post']);
    Route::get('/f/{form:slug}', [P::class, 'form']);
    Route::get('/privacy-policy', [P::class, 'legal'])->defaults('doc', 'privacy');
    Route::get('/terms-and-conditions', [P::class, 'legal'])->defaults('doc', 'terms');
    Route::get('/cookie-policy', [P::class, 'legal'])->defaults('doc', 'cookies');
});
// ---- customer accounts (separate login from the admin team)
Route::prefix('account')->group(function () {
    $A = \App\Http\Controllers\Account\AccountController::class;
    Route::middleware('customer.area:guest')->group(function () use ($A) {
        Route::get('/login', [$A, 'loginForm']);
        Route::post('/login', [$A, 'login'])->middleware('throttle:acct-login');
        Route::get('/register', [$A, 'registerForm']);
        Route::post('/register', [$A, 'register'])->middleware('throttle:acct-register');
        Route::get('/forgot', [$A, 'forgotForm']);
        Route::post('/forgot', [$A, 'forgot'])->middleware('throttle:acct-forgot');
    });
    Route::get('/verify/{id}', [$A, 'verifyEmail'])->name('account.verify')->whereNumber('id')->middleware('throttle:acct-link');
    Route::get('/reset/{id}', [$A, 'resetForm'])->name('account.reset')->whereNumber('id')->middleware('throttle:acct-link');
    Route::post('/reset/{id}', [$A, 'reset'])->whereNumber('id')->middleware('throttle:acct-reset');
    Route::middleware('customer.area:auth')->group(function () use ($A) {
        Route::get('/', [$A, 'dashboard']);
        Route::get('/verify', [$A, 'pending']);
        Route::post('/verify/email', [$A, 'resendEmail'])->middleware('throttle:acct-mail');
        Route::post('/verify/whatsapp', [$A, 'sendWhatsApp'])->middleware('throttle:acct-wa-send');
        Route::post('/verify/whatsapp/check', [$A, 'checkWhatsApp'])->middleware('throttle:acct-wa-check');
        Route::get('/profile', [$A, 'profile']);
        Route::post('/profile', [$A, 'saveProfile']);
        Route::post('/password', [$A, 'savePassword'])->middleware('throttle:acct-pw');
        Route::post('/logout', [$A, 'logout']);
    });
});
// After a deploy, when the admin itself may be broken: open /deploy/finish?token=YOUR_DEPLOY_TOKEN once (see DEPLOY.md).
// Answers 404 unless DEPLOY_TOKEN in .env is set (16+ characters) and matches.
Route::get('/deploy/finish', function (\Illuminate\Http\Request $r) {
    abort_unless(\App\Services\Deploy::allowed($r->query('token', $r->header('X-Deploy-Token'))), 404);
    $lines = \App\Services\Deploy::finish();
    \App\Models\ActivityLog::record('deploy.finish', 'Run after deploy (token)');

    return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8', 'Cache-Control' => 'no-store', 'X-Robots-Tag' => 'noindex']);
})->middleware('throttle:5,1');
// Uploads still open if the public/storage link is missing on the server (the link is faster, so it wins when it exists).
if (! file_exists(public_path('storage'))) {
    Route::get('/storage/{path}', function (string $path) {
        $base = realpath(storage_path('app/public'));
        $file = $base ? realpath($base.DIRECTORY_SEPARATOR.$path) : false;
        abort_unless($file && str_starts_with($file, $base.DIRECTORY_SEPARATOR) && is_file($file), 404);

        return response()->file($file, ['Cache-Control' => 'public, max-age=86400']);
    })->where('path', '.*');
}Route::get('/sitemap.xml', [SeoController::class, 'sitemap']);
Route::get('/robots.txt', [SeoController::class, 'robots']);
Route::post('/f/{form:slug}', [FormController::class, 'submit'])->middleware('throttle:form')->name('form.submit');
Route::post('/courses/{course:slug}/unlock', [P::class, 'unlock'])->middleware('throttle:unlock');
// n8n calls these back (API key in the header — see Settings → Automation)
Route::prefix('api/n8n')->middleware('throttle:n8n-api')->group(function () {
    Route::get('/ping', [\App\Http\Controllers\AutomationApiController::class, 'ping']);
    Route::post('/leads', [\App\Http\Controllers\AutomationApiController::class, 'create']);
    Route::get('/leads/{lead}', [\App\Http\Controllers\AutomationApiController::class, 'show']);
    Route::post('/leads/{lead}/notes', [\App\Http\Controllers\AutomationApiController::class, 'note']);
    Route::match(['put', 'patch', 'post'], '/leads/{lead}', [\App\Http\Controllers\AutomationApiController::class, 'update']);
});
Route::get('/pay/{token}', [\App\Http\Controllers\PaymentController::class, 'start'])->middleware('throttle:pay');
Route::post('/pay/ipn/sslcommerz', [\App\Http\Controllers\PaymentController::class, 'ipn'])->middleware('throttle:pay');
Route::get('/pay/{token}/status', [\App\Http\Controllers\PaymentController::class, 'status'])->middleware('throttle:pay');
Route::match(['get', 'post'], '/pay/{token}/{result}', [\App\Http\Controllers\PaymentController::class, 'back'])->whereIn('result', ['success', 'fail', 'cancel'])->middleware('throttle:pay');
Route::post('/chat', [\App\Http\Controllers\ChatController::class, 'message'])->middleware('throttle:chat');
Route::get('/chat/poll', [\App\Http\Controllers\ChatController::class, 'poll'])->middleware('throttle:chat-poll');
Route::post('/chat/lead', [\App\Http\Controllers\ChatController::class, 'lead'])->middleware('throttle:chat-lead');
Route::post('/t', [TrackController::class, 'store'])->middleware('throttle:track');

Route::model('lead', FormSubmission::class);
Route::model('customer', \App\Models\Customer::class);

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
    Route::post('/settings/n8n-test', [SettingsController::class, 'n8nTest'])->middleware('throttle:6,1');
    Route::post('/settings/n8n-token', [SettingsController::class, 'n8nToken'])->middleware('throttle:6,1');
    Route::get('/settings/n8n-workflow.json', [SettingsController::class, 'n8nWorkflow']);
    Route::post('/settings/chat-test', [SettingsController::class, 'chatTest'])->middleware('throttle:20,1');
    // backup & restore (Super Admin only: "backup" is not in AdminAccess::MAP)
    Route::get('/backup', [BackupController::class, 'index']);
    Route::post('/backup', [BackupController::class, 'create']);
    Route::post('/backup/finish-deploy', [BackupController::class, 'finishDeploy'])->middleware('throttle:5,1');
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

    // customers, legal & cookies, menu
    Route::get('/customers', [\App\Http\Controllers\Admin\CustomersController::class, 'index']);
    Route::post('/customers/settings', [\App\Http\Controllers\Admin\CustomersController::class, 'settings']);
    Route::get('/customers/{customer}', [\App\Http\Controllers\Admin\CustomersController::class, 'show'])->whereNumber('customer');
    Route::post('/customers/{customer}/toggle', [\App\Http\Controllers\Admin\CustomersController::class, 'toggle'])->whereNumber('customer');
    Route::post('/customers/{customer}/verify', [\App\Http\Controllers\Admin\CustomersController::class, 'verify'])->whereNumber('customer');
    Route::post('/customers/{customer}/resend', [\App\Http\Controllers\Admin\CustomersController::class, 'resend'])->whereNumber('customer')->middleware('throttle:10,1');
    Route::delete('/customers/{customer}', [\App\Http\Controllers\Admin\CustomersController::class, 'destroy'])->whereNumber('customer');
    Route::get('/legal', [\App\Http\Controllers\Admin\LegalController::class, 'show']);
    Route::post('/legal', [\App\Http\Controllers\Admin\LegalController::class, 'save']);
    Route::get('/menu', [\App\Http\Controllers\Admin\MenuController::class, 'show']);
    Route::post('/menu', [\App\Http\Controllers\Admin\MenuController::class, 'save']);

    // leads (inbox)
    Route::get('/submissions', fn () => redirect('/admin/leads'));
    Route::get('/notifications', [LeadsController::class, 'bell']);
    Route::get('/leads', [LeadsController::class, 'index']);
    Route::get('/leads/export', [LeadsController::class, 'export']);
    Route::post('/leads/bulk', [LeadsController::class, 'bulk']);
    Route::get('/leads/{lead}', [LeadsController::class, 'show']);
    Route::put('/leads/{lead}', [LeadsController::class, 'update']);
    Route::post('/leads/{lead}/payment', [LeadsController::class, 'payment']);
    Route::get('/requests', [\App\Http\Controllers\Admin\RequestsController::class, 'index']);
    Route::post('/requests/{lead}/status', [\App\Http\Controllers\Admin\RequestsController::class, 'status']);
    Route::get('/chats', [\App\Http\Controllers\Admin\ChatLogController::class, 'index']);
    Route::get('/chats/poll', [\App\Http\Controllers\Admin\ChatLogController::class, 'poll']);
    Route::get('/chats/{session}', [\App\Http\Controllers\Admin\ChatLogController::class, 'show'])->where('session', '[A-Za-z0-9_-]{8,64}');
    Route::post('/chats/{session}/reply', [\App\Http\Controllers\Admin\ChatLogController::class, 'reply'])->where('session', '[A-Za-z0-9_-]{8,64}')->middleware('throttle:60,1');
    Route::delete('/chats/{session}', [\App\Http\Controllers\Admin\ChatLogController::class, 'destroy'])->where('session', '[A-Za-z0-9_-]{8,64}');
    Route::post('/chats/clear', [\App\Http\Controllers\Admin\ChatLogController::class, 'clear']);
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

// A private address for the admin sign-in (Settings > General > Admin sign-in address).
// Registered LAST so every real page wins; the saved address is read per request, so it also works with cached routes.
Route::get('/{loginPath}', [AuthController::class, 'customShow'])->where('loginPath', '[A-Za-z0-9_-]{4,40}');
Route::post('/{loginPath}', [AuthController::class, 'customLogin'])->where('loginPath', '[A-Za-z0-9_-]{4,40}')->middleware('throttle:6,1');
