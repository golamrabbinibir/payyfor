<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BankController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EntryController;
use App\Http\Controllers\FundRequestController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProofController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// One installable app for each kind of account. Open to all, so it can be installed before signing in.
foreach ([
    '/app' => ['client', 'PayyFor', 'Customer', '/login'],
    '/admin/app' => ['admin', 'PayyFor Admin', 'Admin', '/admin'],
    '/supplier/app' => ['supplier', 'PayyFor Supplier', 'Supplier', '/supplier/login'],
] as $path => [$pwa, $name, $badge, $start]) {
    Route::view($path, 'auth.install', compact('pwa', 'name', 'badge', 'start'));
}

// The public front page. Signed-in people see it too, with a button to their account.
Route::view('/', 'welcome')->name('landing');
Route::get('/manifest/app-{kind}.webmanifest', [\App\Http\Controllers\SettingsController::class, 'manifest'])->whereIn('kind', ['admin', 'client', 'supplier']);
Route::get('/b/{token}', [\App\Http\Controllers\ClientBillController::class, 'show'])->middleware('throttle:60,1')->name('bill.made');
Route::get('/bill/{token}', [\App\Http\Controllers\BillLinkController::class, 'show'])->middleware('throttle:60,1')->name('bill.link');
// The link given to suppliers. Only supplier things are shown from here.
Route::get('/supplier', fn () => redirect()->route(auth()->check() ? 'home' : 'vendor.login'));

Route::middleware('visitor')->group(function () {
    Route::get('/register', [AuthController::class, 'registerForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,60');
});

Route::middleware('guest')->group(function () {
    // Three separate doors: customers, admin and suppliers.
    foreach (['client' => ['', 'login'], 'admin' => ['/admin', 'admin.login'], 'vendor' => ['/supplier', 'vendor.login']] as $as => [$prefix, $name]) {
        $show = Route::get("$prefix/login", [AuthController::class, 'show'])->defaults('as', $as)->name($name);
        $send = Route::post("$prefix/login", [AuthController::class, 'login'])->defaults('as', $as);
        // A signed-in team member may still open the customer and supplier doors.
        if ($as !== 'admin') {
            $show->withoutMiddleware('guest')->middleware('visitor');
            $send->withoutMiddleware('guest')->middleware('visitor');
        }
        Route::get("$prefix/forgot-password", [AuthController::class, 'forgot'])->defaults('as', $as)->name("$as.forgot");
        Route::post("$prefix/forgot-password", [AuthController::class, 'sendReset'])->defaults('as', $as)->middleware('throttle:5,15');
    }
    Route::get('/reset-password/{token}', [AuthController::class, 'resetForm'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'reset'])->middleware('throttle:10,15')->name('password.store');
});

Route::middleware(['auth', 'ready', 'team'])->group(function () {
    Route::get('/home', [DashboardController::class, 'home'])->name('home');
    Route::post('/push/subscribe', [\App\Http\Controllers\PushController::class, 'subscribe'])->middleware('throttle:20,1')->name('push.subscribe');
    Route::post('/push/test', [\App\Http\Controllers\PushController::class, 'test'])->middleware('throttle:3,10')->name('push.test');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/profile', [AuthController::class, 'editProfile'])->name('profile.edit');
    Route::put('/profile', [AuthController::class, 'updateProfile'])->name('profile.update');
    Route::get('/password', [AuthController::class, 'editPassword'])->name('password.edit');
    Route::put('/password', [AuthController::class, 'updatePassword'])->name('password.update');
    Route::post('/profile/photo', [\App\Http\Controllers\AccountController::class, 'photo'])->name('profile.photo');
    Route::delete('/profile/photo', [\App\Http\Controllers\AccountController::class, 'removePhoto'])->name('profile.photo.remove');
    Route::get('/notifications', [\App\Http\Controllers\AccountController::class, 'notifications'])->name('notifications');
    Route::post('/notifications/read', [\App\Http\Controllers\AccountController::class, 'read'])->name('notifications.read');

    Route::get('/portal', [DashboardController::class, 'portal'])->middleware('role:client,vendor')->name('portal');
    foreach (['bills', 'funds', 'payments', 'requests'] as $page) {
        Route::get("/portal/$page", [DashboardController::class, 'portal'])->defaults('page', $page)->middleware($page === 'requests' ? 'role:client' : 'role:client,vendor')->name("portal.$page");
    }

    Route::middleware('role:client,admin')->group(function () {
        Route::get('/invoices/topup/{entry}', [InvoiceController::class, 'topup'])->name('invoices.topup');
        Route::get('/invoices/payment/{payment}', [InvoiceController::class, 'payment'])->name('invoices.payment');
    });
    Route::patch('/portal/rate/{id}', [EntryController::class, 'supplierRate'])->whereNumber('id')->middleware(['role:vendor', 'throttle:60,1'])->name('portal.rate');
    Route::post('/pay', [ProofController::class, 'store'])->middleware(['role:client', 'throttle:20,10'])->name('proofs.store');
    Route::get('/proofs/{proof}', [ProofController::class, 'file'])->middleware('role:client,admin')->name('proofs.file');
    Route::post('/fund-requests', [FundRequestController::class, 'store'])->middleware(['role:client', 'throttle:20,10'])->name('requests.store');

    Route::middleware('role:client,vendor')->group(function () {
        Route::get('/chat/messages', [ChatController::class, 'mine'])->name('chat.mine');
        Route::post('/chat/messages', [ChatController::class, 'send'])->middleware('throttle:30,1');
    });

    Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(function () {
        Route::get('/', [DashboardController::class, 'admin'])->name('dashboard');

        // Not listed in TeamAccess, so only the owner gets in.
        Route::get('/settings', [\App\Http\Controllers\SettingsController::class, 'index'])->name('settings');
        Route::post('/settings/{kind}', [\App\Http\Controllers\SettingsController::class, 'store'])->whereIn('kind', array_keys(\App\Support\Brand::KINDS))->name('settings.store');
        Route::delete('/settings/{kind}', [\App\Http\Controllers\SettingsController::class, 'destroy'])->whereIn('kind', array_keys(\App\Support\Brand::KINDS))->name('settings.destroy');
        Route::get('/website', [\App\Http\Controllers\WebsiteController::class, 'index'])->name('website');
        Route::post('/website', [\App\Http\Controllers\WebsiteController::class, 'save'])->name('website.save');
        Route::post('/website/clients', [\App\Http\Controllers\WebsiteController::class, 'addClients'])->name('website.clients.add');
        Route::delete('/website/clients/{id}', [\App\Http\Controllers\WebsiteController::class, 'removeClient'])->name('website.clients.remove');
        Route::post('/email-settings', [\App\Http\Controllers\SettingsController::class, 'mail'])->name('settings.mail');
        Route::post('/email-settings/test', [\App\Http\Controllers\SettingsController::class, 'testMail'])->middleware('throttle:5,10')->name('settings.mail.test');
        Route::get('/email-design', [\App\Http\Controllers\SettingsController::class, 'design'])->name('settings.design');
        Route::post('/email-design/{kind}', [\App\Http\Controllers\SettingsController::class, 'sendSample'])->whereIn('kind', array_keys(\App\Support\MailSamples::KINDS))->middleware('throttle:20,10')->name('settings.design.send');
        Route::post('/top-messages', [\App\Http\Controllers\SettingsController::class, 'messages'])->name('settings.messages');
        Route::get('/team', [\App\Http\Controllers\TeamController::class, 'members'])->name('team');
        Route::post('/team', [\App\Http\Controllers\TeamController::class, 'add'])->name('team.add');
        Route::put('/team/{member}', [\App\Http\Controllers\TeamController::class, 'update'])->name('team.update');
        Route::put('/team/{member}/details', [\App\Http\Controllers\TeamController::class, 'details'])->name('team.details');
        Route::post('/team/{member}/status', [\App\Http\Controllers\TeamController::class, 'status'])->name('team.status');
        Route::post('/team/{member}/password', [\App\Http\Controllers\TeamController::class, 'password'])->name('team.password');

        Route::get('/{role}s', [UserController::class, 'index'])->whereIn('role', ['client', 'vendor'])->name('users.index');
        Route::post('/{role}s', [UserController::class, 'store'])->whereIn('role', ['client', 'vendor'])->name('users.store');
        Route::get('/users/{user}', [UserController::class, 'show'])->name('users.show');
        Route::post('/users/{user}/bill-link', [\App\Http\Controllers\BillLinkController::class, 'create'])->name('users.link');
        Route::delete('/users/{user}/bill-link', [\App\Http\Controllers\BillLinkController::class, 'destroy'])->name('users.link.off');
        Route::post('/users/{user}/bills', [\App\Http\Controllers\ClientBillController::class, 'store'])->name('users.bills.store');
        Route::delete('/users/{user}/bills/{bill}', [\App\Http\Controllers\ClientBillController::class, 'destroy'])->name('users.bills.destroy');
        Route::post('/users/{user}/bills/{bill}/mail', [\App\Http\Controllers\ClientBillController::class, 'mail'])->middleware('throttle:10,5')->name('users.bills.mail');
        Route::post('/users/{user}/resend', [UserController::class, 'resend'])->name('users.resend');
        Route::put('/users/{user}/details', [UserController::class, 'details'])->name('users.details');
        Route::post('/users/{user}/rate-access', [UserController::class, 'rateAccess'])->name('users.rate');
        Route::post('/users/{user}/toggle', [UserController::class, 'toggle'])->name('users.toggle');

        Route::get('/entries/report', [EntryController::class, 'report'])->name('entries.report');
        Route::get('/entries/{entry}/pdf', [EntryController::class, 'pdf'])->name('entries.pdf');
        Route::resource('entries', EntryController::class)->except('show');
        Route::get('/entries/{entry}/receipt', [EntryController::class, 'receipt'])->name('entries.receipt');
        Route::patch('/entries/{entry}/rate', [EntryController::class, 'rate'])->name('entries.rate');

        Route::get('/report', [\App\Http\Controllers\ReportController::class, 'index'])->name('report');
        Route::get('/report/details', [\App\Http\Controllers\ReportController::class, 'details'])->name('report.details');
        Route::post('/report/items', [\App\Http\Controllers\ReportController::class, 'storeItem'])->name('report.items.store');
        Route::delete('/report/items/{item}', [\App\Http\Controllers\ReportController::class, 'destroyItem'])->name('report.items.destroy');
        Route::post('/report/check', [\App\Http\Controllers\ReportController::class, 'check'])->name('report.check');

        Route::get('/treasury', [\App\Http\Controllers\TreasuryController::class, 'index'])->name('treasury');
        Route::post('/treasury/pin', [\App\Http\Controllers\TreasuryController::class, 'setPin'])->middleware('throttle:5,10')->name('treasury.pin');
        Route::post('/treasury/open', [\App\Http\Controllers\TreasuryController::class, 'open'])->middleware('throttle:5,10')->name('treasury.open');
        Route::post('/treasury/lock', [\App\Http\Controllers\TreasuryController::class, 'lock'])->name('treasury.lock');
        Route::post('/treasury/moves', [\App\Http\Controllers\TreasuryController::class, 'store'])->name('treasury.store');
        Route::delete('/treasury/moves/{move}', [\App\Http\Controllers\TreasuryController::class, 'destroy'])->name('treasury.destroy');

        Route::get('/requests', [FundRequestController::class, 'index'])->name('requests.index');
        Route::post('/requests/{fundRequest}/reject', [FundRequestController::class, 'reject'])->name('requests.reject');

        Route::get('/approvals', [ProofController::class, 'index'])->name('approvals.index');
        Route::post('/approvals/{proof}/approve', [ProofController::class, 'approve'])->name('approvals.approve');
        Route::post('/approvals/{proof}/reject', [ProofController::class, 'reject'])->name('approvals.reject');
        Route::get('/banks', [BankController::class, 'index'])->name('banks.index');
        Route::post('/banks', [BankController::class, 'store'])->name('banks.store');
        Route::post('/banks/{bank}/toggle', [BankController::class, 'toggle'])->name('banks.toggle');

        Route::get('/chat', [ChatController::class, 'index'])->name('chat.index');
        Route::get('/chat/unread', [ChatController::class, 'unread'])->name('chat.unread');
        Route::get('/chat/visitors/{chat}/messages', [\App\Http\Controllers\VisitorChatController::class, 'messages'])->name('chat.visitor.messages');
        Route::post('/chat/visitors/{chat}/messages', [\App\Http\Controllers\VisitorChatController::class, 'reply'])->middleware('throttle:60,1');
        Route::delete('/chat/visitors/{chat}', [\App\Http\Controllers\VisitorChatController::class, 'destroy'])->name('chat.visitor.destroy');
        Route::get('/chat/{user}/messages', [ChatController::class, 'show'])->name('chat.show');
        Route::post('/chat/{user}/messages', [ChatController::class, 'reply'])->middleware('throttle:60,1');

        Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
        Route::get('/users/{user}/pay', [PaymentController::class, 'create'])->name('payments.create');
        Route::post('/users/{user}/payments', [PaymentController::class, 'store'])->name('payments.store');
        Route::delete('/payments/{payment}', [PaymentController::class, 'destroy'])->name('payments.destroy');
    });
});

// Website live chat, open to visitors without an account.
Route::get('/live-chat', [\App\Http\Controllers\VisitorChatController::class, 'read'])->name('visitor.chat');
Route::post('/live-chat', [\App\Http\Controllers\VisitorChatController::class, 'send'])->middleware('throttle:15,1');
