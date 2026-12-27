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

Route::post('bahasa/{locale}', [PeopleController::class, 'language'])->middleware('throttle:60,1')->name('language');
Route::middleware('guest')->group(function () {
    Route::get('masuk', [AuthController::class, 'login'])->name('login');
    Route::post('masuk', [AuthController::class, 'enter'])->middleware('throttle:masuk');
    Route::get('daftar', [AuthController::class, 'register'])->name('register');
    Route::post('daftar', [AuthController::class, 'signUp'])->middleware('throttle:daftar');
    Route::get('lupa', [AuthController::class, 'forgot'])->name('password.request');
    Route::post('lupa', [AuthController::class, 'sendReset'])->middleware('throttle:daftar');
    Route::get('kata-laluan/{token}', [AuthController::class, 'reset'])->name('password.reset');
    Route::post('kata-laluan', [AuthController::class, 'saveReset'])->middleware('throttle:masuk')->name('password.save');
});
Route::get('jemputan/{token}', [AuthController::class, 'invite'])->middleware('throttle:masuk')->name('invite');
Route::post('jemputan/{token}', [AuthController::class, 'accept'])->middleware('throttle:masuk');

Route::middleware(['auth', 'auth.session', 'tenant'])->group(function () {
    Route::post('keluar', [AuthController::class, 'leave'])->name('logout');
    Route::get('/', [HomeController::class, 'home'])->name('home');
    Route::get('peta', [HomeController::class, 'map'])->name('map');
    Route::get('tempah', [HomeController::class, 'calendar'])->name('calendar');
    Route::get('aktiviti', [HomeController::class, 'feed'])->name('feed');
    Route::get('notis', [HomeController::class, 'notices'])->name('notices');
    Route::get('scan', [ItemController::class, 'scan'])->name('scan');
    Route::get('t/{value}', [ItemController::class, 'tag'])->name('tag');
    Route::get('gambar/{path}', fn (string $path) => Photos::respond($path))->where('path', '.*')->name('photo');

    Route::get('alat', [ItemController::class, 'index'])->name('items');
    Route::get('alat/{item}', [ItemController::class, 'show'])->whereNumber('item')->name('items.show');
    Route::post('alat/{item}/ambil', [DeskController::class, 'take'])->name('take');
    Route::post('alat/{item}/pulang', [DeskController::class, 'giveBack'])->name('return');
    Route::post('alat/{item}/ambil-alih', [DeskController::class, 'handOver'])->name('handover');
    Route::post('alat/{item}/lokasi', [DeskController::class, 'move'])->name('move');
    Route::post('alat/{item}/rosak', [DeskController::class, 'broken'])->name('broken');
    Route::post('alat/{item}/nak', [DeskController::class, 'wait'])->name('wait');
    Route::post('alat/{item}/ingatkan', [DeskController::class, 'remind'])->middleware('throttle:20,1')->name('remind');
    Route::post('alat/{item}/tempah', [DeskController::class, 'book'])->name('book');
    Route::delete('tempahan/{booking}', [DeskController::class, 'unbook'])->name('unbook');
    Route::post('aktiviti/{activity}/komen', [DeskController::class, 'comment'])->middleware('throttle:30,1')->name('comment');

    Route::get('set', [KitController::class, 'index'])->name('kits');
    Route::get('set/{kit}', [KitController::class, 'show'])->whereNumber('kit')->name('kits.show');
    Route::post('set/{kit}/ambil', [DeskController::class, 'takeKit'])->name('kits.take');
    Route::post('set/{kit}/pulang', [DeskController::class, 'returnKit'])->name('kits.return');

    Route::get('orang', [PeopleController::class, 'index'])->name('people');
    Route::get('orang/{user}', [PeopleController::class, 'show'])->whereNumber('user')->name('people.show');
    Route::get('akaun', [PeopleController::class, 'account'])->name('account');
    Route::put('akaun', [PeopleController::class, 'saveAccount']);

    Route::middleware('can:admin')->group(function () {
        Route::get('alat/baru', [ItemController::class, 'create'])->name('items.create');
        Route::get('alat/import', [ImportController::class, 'form'])->name('import');
        Route::post('alat/import', [ImportController::class, 'read'])->middleware('throttle:20,1');
        Route::get('alat/import/semak', [ImportController::class, 'check'])->name('import.check');
        Route::post('alat/import/semak', [ImportController::class, 'save']);
        Route::get('alat/import/templat.xlsx', [ImportController::class, 'template'])->name('import.template');
        Route::post('alat', [ItemController::class, 'store'])->name('items.store');
        Route::get('alat/{item}/ubah', [ItemController::class, 'edit'])->name('items.edit');
        Route::put('alat/{item}', [ItemController::class, 'update'])->name('items.update');
        Route::post('alat/{item}/siap', [DeskController::class, 'fixed'])->name('fixed');
        Route::post('alat/{item}/tag', [ItemController::class, 'newTag'])->name('tags.new');
        Route::get('set/baru', [KitController::class, 'create'])->name('kits.create');
        Route::post('set', [KitController::class, 'store'])->name('kits.store');
        Route::get('set/{kit}/ubah', [KitController::class, 'edit'])->name('kits.edit');
        Route::get('set/{kit}/label', [KitController::class, 'label'])->name('kits.label');
        Route::put('set/{kit}', [KitController::class, 'update'])->name('kits.update');
        Route::delete('set/{kit}', [KitController::class, 'destroy'])->name('kits.destroy');
        Route::get('audit', [AuditController::class, 'index'])->name('audit');
        Route::post('audit', [AuditController::class, 'start'])->name('audit.start');
        Route::get('audit/{audit}', [AuditController::class, 'show'])->whereNumber('audit')->name('audit.show');
        Route::post('audit/{audit}/kira', [AuditController::class, 'mark'])->name('audit.mark');
        Route::get('audit/{audit}/semak', [AuditController::class, 'review'])->name('audit.review');
        Route::post('audit/{audit}/tamat', [AuditController::class, 'close'])->name('audit.close');
        Route::delete('audit/{audit}', [AuditController::class, 'destroy'])->name('audit.destroy');
        Route::get('servis', [ServiceController::class, 'index'])->name('service');
        Route::get('servis/rekod.csv', [ServiceController::class, 'csv'])->name('service.csv');
        Route::post('alat/{item}/servis', [ServiceController::class, 'record'])->name('service.record');
        Route::delete('servis/{log}', [ServiceController::class, 'dropLog'])->name('service.drop');
        Route::post('alat/{item}/jadual', [ServiceController::class, 'plan'])->name('plans.store');
        Route::put('jadual/{plan}', [ServiceController::class, 'savePlan'])->name('plans.update');
        Route::delete('jadual/{plan}', [ServiceController::class, 'dropPlan'])->name('plans.drop');
        Route::post('alat/{item}/meter', [ServiceController::class, 'meter'])->name('meter');
        Route::post('tag/pasang', [ItemController::class, 'pair'])->name('tags.pair');
        Route::get('label', [ItemController::class, 'labels'])->name('labels');
        Route::post('orang', [PeopleController::class, 'store'])->name('people.store');
        Route::put('orang/{user}', [PeopleController::class, 'update'])->name('people.update');
        Route::post('orang/{user}/jemput', [PeopleController::class, 'invite'])->name('people.invite');
        Route::get('tempat', [PlaceController::class, 'index'])->name('places');
        Route::post('tempat', [PlaceController::class, 'store'])->name('places.store');
        Route::put('tempat/{location}', [PlaceController::class, 'update'])->name('places.update');
        Route::delete('tempat/{location}', [PlaceController::class, 'destroy'])->name('places.destroy');
        Route::post('tempat/{location}/kaunter', [PlaceController::class, 'kiosk'])->name('places.kiosk');
        Route::get('peringatan', [AlertController::class, 'index'])->name('alerts');
        Route::post('peringatan/ujian', [AlertController::class, 'test'])->middleware('throttle:5,1')->name('alerts.test');
        Route::get('laporan', [HomeController::class, 'reports'])->name('reports');
        Route::get('laporan/bulanan', [HomeController::class, 'month'])->name('reports.month');
        Route::get('laporan/pinjaman.csv', [HomeController::class, 'csv'])->name('reports.csv');
    });
});

Route::match(['get', 'post'], 'e-mel/henti/{id}', [AlertController::class, 'stop'])->whereNumber('id')->middleware(['signed', 'throttle:30,1'])->name('mail.stop');
Route::withoutMiddleware('web')->group(function () {
    Route::get('webhook/whatsapp', [AlertController::class, 'verify']);
    Route::post('webhook/whatsapp', [AlertController::class, 'hook']);
});

Route::prefix('kaunter/{kiosk}')->middleware(['tenant:kiosk', 'throttle:kaunter'])->group(function () {
    Route::get('/', [KioskController::class, 'show'])->name('kiosk');
    Route::post('ambil', [KioskController::class, 'take'])->name('kiosk.take');
    Route::post('pulang', [KioskController::class, 'giveBack'])->name('kiosk.return');
    Route::get('gambar/{path}', fn (string $kiosk, string $path) => Photos::respond($path))->where('path', '.*')->withoutMiddleware('throttle:kaunter')->name('kiosk.photo');
});

// Supaya halaman 404 pun ikut bahasa pilihan.
Route::fallback(fn () => abort(404));
