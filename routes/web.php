<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\Auth\LoginController;
use App\Http\Controllers\Admin\Dashboard\DashboardController;
use App\Http\Controllers\Admin\Push\PushSubscriptionController;
use App\Http\Controllers\Admin\User\RoleController;
use App\Http\Controllers\Admin\User\RoleTransferController;
use App\Http\Controllers\Admin\User\UserController;
use App\Http\Controllers\Admin\Setting\SettingController;
use App\Http\Controllers\Admin\Search\SearchController;
use App\Http\Controllers\Frontend\SmartPage\BookingController;
use App\Http\Controllers\Frontend\SmartPage\HtmlPageController;
use App\Http\Controllers\Frontend\SmartPage\PublicSmartPageController;
use App\Http\Controllers\Frontend\SmartPage\TakenSlotController;
use App\Http\Controllers\Frontend\SmartPage\WhyChooseUsPageController;
use App\Http\Controllers\Admin\Prospect\BookingListController;
use App\Http\Controllers\Admin\Prospect\ProspectController;
use App\Http\Controllers\Admin\Prospect\SmartLinkListController;
use App\Http\Controllers\Admin\Prospect\SmartPageController;
use App\Http\Controllers\Admin\Prospect\SmartDashboardController;
use App\Http\Controllers\Admin\Prospect\SmartTemplateController;
use App\Http\Controllers\Admin\Prospect\IntentSettingController;
use App\Http\Controllers\Admin\Setting\InstagramSettingController;
use App\Http\Controllers\Admin\Setting\WhatsAppConnectionController;
use App\Http\Controllers\Admin\Setting\BookingMessageController;
use App\Http\Controllers\Admin\Setting\BookingSlotsController;
use App\Http\Controllers\Admin\Setting\ClientReviewController;
use App\Http\Controllers\Admin\Setting\WhyChooseUsController;
use App\Http\Controllers\Api\InstagramWorkerController;

/*
 * Called by the local worker PC (local_pc_instagram_script), not by a browser: a shared
 * secret stands in for a login, and the CSRF token a session would carry does not exist.
 */
Route::prefix('api/instagram')->middleware('throttle:120,1')->group(function () {
    Route::get('session', [InstagramWorkerController::class, 'session'])->name('instagram.worker.session');
    Route::get('pending', [InstagramWorkerController::class, 'pending'])->name('instagram.worker.pending');
    Route::post('result', [InstagramWorkerController::class, 'result'])->name('instagram.worker.result');
});

Route::get('/', fn () => redirect()->route('login'));
Route::get('/login', [LoginController::class, 'show'])->name('login');
Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:6,1')->name('login.submit');

/*
|--------------------------------------------------------------------------
| Smart Links MVP
|--------------------------------------------------------------------------
| Public Smart Page + the prospect/intent workflow described in the scope PDF.
*/

Route::get('/why-choose-us', WhyChooseUsPageController::class)->name('why-choose-us');
Route::get('/s/{slug}', [PublicSmartPageController::class, 'legacy'])->name('smart.page.legacy');

// 'menu' checks the user's role: every route name here must be listed in App\Support\AdminMenu.
Route::prefix('admin')->name('admin.')->middleware(['auth', 'menu', 'throttle:200,1'])->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/search', SearchController::class)->name('search');

    // Browser notifications: save or remove this device.
    Route::post('push-subscription', [PushSubscriptionController::class, 'store'])->middleware('throttle:20,1,push')->name('push.store');
    Route::delete('push-subscription', [PushSubscriptionController::class, 'destroy'])->middleware('throttle:20,1,push')->name('push.destroy');

    Route::get('smart-links', SmartLinkListController::class)->name('smart-links.index');
    Route::get('bookings', BookingListController::class)->name('bookings.index');

    Route::get('prospects', [ProspectController::class, 'index'])->name('prospects.index');
    Route::get('prospects/create', [ProspectController::class, 'create'])->name('prospects.create');
    Route::post('prospects', [ProspectController::class, 'store'])->name('prospects.store');
    Route::get('prospects/{prospect}', [ProspectController::class, 'show'])->name('prospects.show');
    Route::get('prospects/{prospect}/edit', [ProspectController::class, 'edit'])->name('prospects.edit');
    Route::put('prospects/{prospect}', [ProspectController::class, 'update'])->name('prospects.update');
    Route::delete('prospects/{prospect}', [ProspectController::class, 'destroy'])->name('prospects.destroy');
    Route::put('prospects/{prospect}/status', [ProspectController::class, 'updateStatus'])->name('prospects.status');
    Route::post('prospects/{prospect}/regenerate-link', [ProspectController::class, 'regenerateLink'])->name('prospects.regenerate');

    Route::get('prospects/{prospect}/page', [SmartPageController::class, 'edit'])->name('prospects.page.edit');
    Route::put('prospects/{prospect}/page', [SmartPageController::class, 'update'])->name('prospects.page.update');

    Route::get('smart-templates', [SmartTemplateController::class, 'index'])->name('templates.index');
    Route::get('smart-templates/{template}/preview', [SmartTemplateController::class, 'preview'])->name('templates.preview');

    Route::get('smart-dashboard', [SmartDashboardController::class, 'index'])->name('smart.dashboard');
    Route::get('intent-settings', [IntentSettingController::class, 'index'])->name('intent.settings');
    Route::put('intent-settings', [IntentSettingController::class, 'update'])->name('intent.settings.update');

    Route::resource('users', UserController::class)->except('show');
    Route::post('users/import', [UserController::class, 'import'])->name('users.import');
    Route::get('users-export', [UserController::class, 'export'])->name('users.export');

    Route::resource('roles', RoleController::class)->except('show');
    Route::put('roles/{role}/status', [RoleController::class, 'updateStatus'])->name('roles.status');
    Route::post('roles/import', [RoleTransferController::class, 'import'])->name('roles.import');
    Route::get('roles-export', [RoleTransferController::class, 'export'])->name('roles.export');

    Route::get('settings', [SettingController::class, 'index'])->name('settings.index');
    Route::put('settings', [SettingController::class, 'update'])->name('settings.update');
    Route::get('settings/whatsapp', WhatsAppConnectionController::class)->name('whatsapp.connection');
    Route::post('settings/whatsapp/restart', [WhatsAppConnectionController::class, 'restart'])->middleware('throttle:10,1,whatsapp')->name('whatsapp.restart');
    Route::post('settings/whatsapp/logout', [WhatsAppConnectionController::class, 'logout'])->middleware('throttle:10,1,whatsapp')->name('whatsapp.logout');
    Route::get('settings/whatsapp-scan', [BookingMessageController::class, 'edit'])->name('settings.whatsapp');
    Route::put('settings/whatsapp-scan', [BookingMessageController::class, 'update'])->name('settings.whatsapp.update');
    // Switched off for now, together with its menu in AdminMenu.
    // Route::get('settings/why-choose-us', [WhyChooseUsController::class, 'edit'])->name('settings.why-choose-us');
    // Route::put('settings/why-choose-us', [WhyChooseUsController::class, 'update'])->name('settings.why-choose-us.update');
    Route::get('settings/client-review', [ClientReviewController::class, 'edit'])->name('settings.client-review');
    Route::put('settings/client-review', [ClientReviewController::class, 'update'])->name('settings.client-review.update');
    Route::get('settings/booking-slots', [BookingSlotsController::class, 'edit'])->name('settings.booking-slots');
    Route::put('settings/booking-slots', [BookingSlotsController::class, 'update'])->name('settings.booking-slots.update');
    // Switched off for now, together with its menu in AdminMenu.
    // Route::get('instagram-settings', [InstagramSettingController::class, 'index'])->name('instagram.settings');
    // Route::put('instagram-settings', [InstagramSettingController::class, 'update'])->name('instagram.settings.update');
});

/*
|--------------------------------------------------------------------------
| Public Smart Page — /{link}/{name}
|--------------------------------------------------------------------------
| Registered LAST and on purpose. A two-segment route at the root would otherwise
| swallow every other URL, so it sits after the admin group and the id segment is
| constrained to digits: "admin", "login" and friends can never match it. Only the
| id identifies the page; {name} is cosmetic and a stale one is redirected, which
| is what lets two prospects share a business name without sharing a URL.
*/
Route::get('/{link}/{name}', [PublicSmartPageController::class, 'show'])
    ->whereNumber('link')->name('smart.page');

Route::get('/{link}/{name}/website-demo', [HtmlPageController::class, 'show'])
    ->whereNumber('link')->name('smart.html');

Route::get('/{link}/html/view', [HtmlPageController::class, 'legacy'])
    ->whereNumber('link')->name('smart.html.legacy');

Route::post('/{link}/book', BookingController::class)
    ->whereNumber('link')->middleware('throttle:10,10,booking')->name('smart.book');

Route::get('/{link}/book/taken', TakenSlotController::class)
    ->whereNumber('link')->middleware('throttle:60,1,taken')->name('smart.book.taken');

Route::post('/{link}/track', [PublicSmartPageController::class, 'track'])
    ->whereNumber('link')->middleware('throttle:240,1')->name('smart.track');
