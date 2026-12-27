<?php

use App\Http\Controllers\AlertController;
use App\Http\Controllers\AuditController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DeskController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\KioskController;
use App\Http\Controllers\KitController;
use App\Http\Controllers\PeopleController;
use App\Http\Controllers\PlaceController;
use App\Http\Controllers\ServiceController;
use App\Support\Photos;
use Illuminate\Support\Facades\Route;

Route::post('language/{locale}', [PeopleController::class, 'language'])->middleware('throttle:60,1')->name('language');
Route::middleware('guest')->group(function () {
    Route::get('login', [AuthController::class, 'login'])->name('login');
    Route::post('login', [AuthController::class, 'enter'])->middleware('throttle:masuk');
    Route::get('register', [AuthController::class, 'register'])->name('register');
    Route::post('register', [AuthController::class, 'signUp'])->middleware('throttle:daftar');
    Route::get('forgot-password', [AuthController::class, 'forgot'])->name('password.request');
    Route::post('forgot-password', [AuthController::class, 'sendReset'])->middleware('throttle:daftar');
    Route::get('password/{token}', [AuthController::class, 'reset'])->name('password.reset');
    Route::post('password', [AuthController::class, 'saveReset'])->middleware('throttle:masuk')->name('password.save');
});
Route::get('invite/{token}', [AuthController::class, 'invite'])->middleware('throttle:masuk')->name('invite');
Route::post('invite/{token}', [AuthController::class, 'accept'])->middleware('throttle:masuk');

Route::middleware(['auth', 'auth.session', 'tenant'])->group(function () {
    Route::post('logout', [AuthController::class, 'leave'])->name('logout');
    Route::get('/', [HomeController::class, 'home'])->name('home');
    Route::get('map', [HomeController::class, 'map'])->name('map');
    Route::get('bookings', [HomeController::class, 'calendar'])->name('calendar');
    Route::get('activity', [HomeController::class, 'feed'])->name('feed');
    Route::get('notices', [HomeController::class, 'notices'])->name('notices');
    Route::get('scan', [ItemController::class, 'scan'])->name('scan');
    Route::get('t/{value}', [ItemController::class, 'tag'])->name('tag');
    Route::get('photos/{path}', fn (string $path) => Photos::respond($path))->where('path', '.*')->name('photo');

    Route::get('tools', [ItemController::class, 'index'])->name('items');
    Route::get('tools/{item}', [ItemController::class, 'show'])->whereNumber('item')->name('items.show');
    Route::post('tools/{item}/borrow', [DeskController::class, 'take'])->name('take');
    Route::post('tools/{item}/return', [DeskController::class, 'giveBack'])->name('return');
    Route::post('tools/{item}/take-over', [DeskController::class, 'handOver'])->name('handover');
    Route::post('tools/{item}/location', [DeskController::class, 'move'])->name('move');
    Route::post('tools/{item}/broken', [DeskController::class, 'broken'])->name('broken');
    Route::post('tools/{item}/queue', [DeskController::class, 'wait'])->name('wait');
    Route::post('tools/{item}/remind', [DeskController::class, 'remind'])->middleware('throttle:20,1')->name('remind');
    Route::post('tools/{item}/book', [DeskController::class, 'book'])->name('book');
    Route::delete('bookings/{booking}', [DeskController::class, 'unbook'])->name('unbook');
    Route::post('activity/{activity}/comments', [DeskController::class, 'comment'])->middleware('throttle:30,1')->name('comment');

    Route::get('kits', [KitController::class, 'index'])->name('kits');
    Route::get('kits/{kit}', [KitController::class, 'show'])->whereNumber('kit')->name('kits.show');
    Route::post('kits/{kit}/borrow', [DeskController::class, 'takeKit'])->name('kits.take');
    Route::post('kits/{kit}/book', [DeskController::class, 'bookKit'])->name('kits.book');
    Route::post('kits/{kit}/return', [DeskController::class, 'returnKit'])->name('kits.return');

    Route::get('people', [PeopleController::class, 'index'])->name('people');
    Route::get('people/{user}', [PeopleController::class, 'show'])->whereNumber('user')->name('people.show');
    Route::get('account', [PeopleController::class, 'account'])->name('account');
    Route::put('account', [PeopleController::class, 'saveAccount']);

    Route::middleware('can:admin')->group(function () {
        Route::get('tools/new', [ItemController::class, 'create'])->name('items.create');
        Route::get('tools/import', [ImportController::class, 'form'])->name('import');
        Route::post('tools/import', [ImportController::class, 'read'])->middleware('throttle:20,1');
        Route::get('tools/import/check', [ImportController::class, 'check'])->name('import.check');
        Route::post('tools/import/check', [ImportController::class, 'save']);
        Route::get('tools/import/template.xlsx', [ImportController::class, 'template'])->name('import.template');
        Route::post('tools', [ItemController::class, 'store'])->name('items.store');
        Route::get('tools/{item}/edit', [ItemController::class, 'edit'])->name('items.edit');
        Route::put('tools/{item}', [ItemController::class, 'update'])->name('items.update');
        Route::post('tools/{item}/fixed', [DeskController::class, 'fixed'])->name('fixed');
        Route::post('tools/{item}/tag', [ItemController::class, 'newTag'])->name('tags.new');
        Route::get('kits/new', [KitController::class, 'create'])->name('kits.create');
        Route::post('kits', [KitController::class, 'store'])->name('kits.store');
        Route::get('kits/{kit}/edit', [KitController::class, 'edit'])->name('kits.edit');
        Route::get('kits/{kit}/label', [KitController::class, 'label'])->name('kits.label');
        Route::put('kits/{kit}', [KitController::class, 'update'])->name('kits.update');
        Route::delete('kits/{kit}', [KitController::class, 'destroy'])->name('kits.destroy');
        Route::get('audit', [AuditController::class, 'index'])->name('audit');
        Route::post('audit', [AuditController::class, 'start'])->name('audit.start');
        Route::get('audit/{audit}', [AuditController::class, 'show'])->whereNumber('audit')->name('audit.show');
        Route::post('audit/{audit}/count', [AuditController::class, 'mark'])->name('audit.mark');
        Route::get('audit/{audit}/review', [AuditController::class, 'review'])->name('audit.review');
        Route::post('audit/{audit}/finish', [AuditController::class, 'close'])->name('audit.close');
        Route::delete('audit/{audit}', [AuditController::class, 'destroy'])->name('audit.destroy');
        Route::get('service', [ServiceController::class, 'index'])->name('service');
        Route::get('service/records.csv', [ServiceController::class, 'csv'])->name('service.csv');
        Route::post('tools/{item}/service', [ServiceController::class, 'record'])->name('service.record');
        Route::delete('service/{log}', [ServiceController::class, 'dropLog'])->name('service.drop');
        Route::post('tools/{item}/plans', [ServiceController::class, 'plan'])->name('plans.store');
        Route::put('plans/{plan}', [ServiceController::class, 'savePlan'])->name('plans.update');
        Route::delete('plans/{plan}', [ServiceController::class, 'dropPlan'])->name('plans.drop');
        Route::post('tools/{item}/meter', [ServiceController::class, 'meter'])->name('meter');
        Route::post('tags/pair', [ItemController::class, 'pair'])->name('tags.pair');
        Route::get('labels', [ItemController::class, 'labels'])->name('labels');
        Route::post('people', [PeopleController::class, 'store'])->name('people.store');
        Route::put('people/{user}', [PeopleController::class, 'update'])->name('people.update');
        Route::post('people/{user}/invite', [PeopleController::class, 'invite'])->name('people.invite');
        Route::get('places', [PlaceController::class, 'index'])->name('places');
        Route::post('places', [PlaceController::class, 'store'])->name('places.store');
        Route::put('places/{location}', [PlaceController::class, 'update'])->name('places.update');
        Route::delete('places/{location}', [PlaceController::class, 'destroy'])->name('places.destroy');
        Route::post('places/{location}/kiosk', [PlaceController::class, 'kiosk'])->name('places.kiosk');
        Route::get('reminders', [AlertController::class, 'index'])->name('alerts');
        Route::post('reminders/test', [AlertController::class, 'test'])->middleware('throttle:5,1')->name('alerts.test');
        Route::get('reports', [HomeController::class, 'reports'])->name('reports');
        Route::get('reports/monthly', [HomeController::class, 'month'])->name('reports.month');
        Route::get('reports/loans.csv', [HomeController::class, 'csv'])->name('reports.csv');
    });
});

Route::match(['get', 'post'], 'email/stop/{id}', [AlertController::class, 'stop'])->whereNumber('id')->middleware(['signed', 'throttle:30,1'])->name('mail.stop');
Route::withoutMiddleware('web')->group(function () {
    Route::get('webhook/whatsapp', [AlertController::class, 'verify']);
    Route::post('webhook/whatsapp', [AlertController::class, 'hook']);
});

Route::prefix('kiosk/{kiosk}')->middleware(['tenant:kiosk', 'throttle:kaunter'])->group(function () {
    Route::get('/', [KioskController::class, 'show'])->name('kiosk');
    Route::post('borrow', [KioskController::class, 'take'])->name('kiosk.take');
    Route::post('return', [KioskController::class, 'giveBack'])->name('kiosk.return');
    Route::post('kits/borrow', [KioskController::class, 'takeKit'])->name('kiosk.kit.take');
    Route::post('kits/return', [KioskController::class, 'returnKit'])->name('kiosk.kit.return');
    Route::get('photos/{path}', fn (string $kiosk, string $path) => Photos::respond($path))->where('path', '.*')->withoutMiddleware('throttle:kaunter')->name('kiosk.photo');
});

// Supaya halaman 404 pun ikut bahasa pilihan.
Route::fallback(fn () => abort(404));
