<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuditController;
use App\Http\Controllers\AvailableRoomsController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\CashController;
use App\Http\Controllers\CurrentPropertyController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FolioController;
use App\Http\Controllers\GuestContactController;
use App\Http\Controllers\GuestController;
use App\Http\Controllers\GuestIdentityController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PropertyController;
use App\Http\Controllers\ReceiptListController;
use App\Http\Controllers\ReceivableController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\ReservationRoomController;
use App\Http\Controllers\ReservationStatusController;
use App\Http\Controllers\RoomBoardController;
use App\Http\Controllers\RoomBulkController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\RoomTypeController;
use App\Http\Controllers\ShiftController;
use App\Http\Controllers\StayController;
use App\Http\Controllers\TodayController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', EnsureUserIsActive::class])->group(function () {
    Route::get('/', DashboardController::class)->name('home');

    Route::get('/calendar', CalendarController::class)->name('calendar');
    Route::get('/today', TodayController::class)->name('today');
    Route::get('/available-rooms', AvailableRoomsController::class)->name('available-rooms');
    Route::get('/room-board', [RoomBoardController::class, 'index'])->name('room-board.index');
    Route::put('/room-board/{room}', [RoomBoardController::class, 'update'])->name('room-board.update');
    Route::get('/guests', [GuestController::class, 'index'])->name('guests.index');
    Route::get('/guests/{guest}', [GuestController::class, 'show'])->whereNumber('guest')->name('guests.show');
    Route::put('/guests/{guest}', [GuestContactController::class, 'updateGuest'])->whereNumber('guest')->name('guests.update');
    Route::get('/receipts', ReceiptListController::class)->name('receipts');
    Route::get('/receivables', ReceivableController::class)->name('receivables');
    Route::resource('reservations', ReservationController::class)->only(['index', 'store', 'show', 'update']);
    Route::put('reservations/{reservation}/status', [ReservationStatusController::class, 'update'])->name('reservations.status');
    Route::post('reservations/{reservation}/check-in', [StayController::class, 'checkIn'])->name('reservations.check-in');
    Route::post('reservations/{reservation}/check-out', [StayController::class, 'checkOut'])->name('reservations.check-out');
    Route::post('reservations/{reservation}/check-out/request', [StayController::class, 'requestCheckout'])->name('reservations.check-out-request');

    // Folio dan pembayaran: tidak ada rute hapus; koreksi hanya lewat void.
    Route::post('reservations/{reservation}/folio-items', [FolioController::class, 'store'])->name('folio-items.store');
    Route::post('folio-items/{folio_item}/approve', [FolioController::class, 'approve'])->name('folio-items.approve');
    Route::post('folio-items/{folio_item}/void', [FolioController::class, 'void'])->name('folio-items.void');
    Route::post('folio-items/{folio_item}/void/approve', [FolioController::class, 'approveVoid'])->name('folio-items.void-approve');
    Route::post('folio-items/{folio_item}/void/reject', [FolioController::class, 'rejectVoid'])->name('folio-items.void-reject');

    Route::post('reservations/{reservation}/payments', [PaymentController::class, 'store'])->name('payments.store');
    Route::get('payments/{payment}/receipt', [PaymentController::class, 'receipt'])->name('payments.receipt');
    Route::get('payments/{payment}/proof', [PaymentController::class, 'proof'])->name('payments.proof');
    Route::post('payments/{payment}/void', [PaymentController::class, 'void'])->name('payments.void');
    Route::post('payments/{payment}/void/approve', [PaymentController::class, 'approveVoid'])->name('payments.void-approve');
    Route::post('payments/{payment}/void/reject', [PaymentController::class, 'rejectVoid'])->name('payments.void-reject');

    // Kas: shift kasir, pengeluaran, dan setoran (tanpa rute hapus).
    Route::resource('shifts', ShiftController::class)->only(['index', 'store', 'show']);
    Route::post('shifts/{shift}/close', [ShiftController::class, 'close'])->name('shifts.close');
    Route::post('shifts/{shift}/expenses', [CashController::class, 'storeExpense'])->name('cash-expenses.store');
    Route::post('shifts/{shift}/deposits', [CashController::class, 'storeDeposit'])->name('cash-deposits.store');
    Route::post('cash-deposits/{cash_deposit}/confirm', [CashController::class, 'confirmDeposit'])->name('cash-deposits.confirm');
    Route::post('cash-expenses/{cash_expense}/void', [CashController::class, 'voidExpense'])->name('cash-expenses.void');
    Route::post('cash-expenses/{cash_expense}/void/approve', [CashController::class, 'approveExpenseVoid'])->name('cash-expenses.void-approve');
    Route::post('cash-expenses/{cash_expense}/void/reject', [CashController::class, 'rejectExpenseVoid'])->name('cash-expenses.void-reject');
    Route::post('cash-deposits/{cash_deposit}/void', [CashController::class, 'voidDeposit'])->name('cash-deposits.void');
    Route::post('cash-deposits/{cash_deposit}/void/approve', [CashController::class, 'approveDepositVoid'])->name('cash-deposits.void-approve');
    Route::post('cash-deposits/{cash_deposit}/void/reject', [CashController::class, 'rejectDepositVoid'])->name('cash-deposits.void-reject');

    Route::post('reservation-rooms/{reservation_room}/extend', [StayController::class, 'extend'])->name('reservation-rooms.extend');
    Route::put('reservations/{reservation}/identity', [GuestIdentityController::class, 'update'])->name('reservations.identity');
    Route::put('reservations/{reservation}/guest', [GuestContactController::class, 'update'])->name('reservations.guest');
    Route::get('audit', [AuditController::class, 'index'])->name('audit.index');

    // Laporan: owner saja.
    Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('reports/excel', [ReportController::class, 'excel'])->name('reports.excel');
    Route::get('reports/pdf', [ReportController::class, 'pdf'])->name('reports.pdf');

    Route::put('reservation-rooms/{reservation_room}', [ReservationRoomController::class, 'update'])->name('reservation-rooms.update');

    Route::put('/current-property', [CurrentPropertyController::class, 'update'])->name('current-property.update');
    Route::get('/account/password', [AccountController::class, 'password'])->name('account.password');

    // Master data: dikelola owner (otorisasi lewat policy), resepsionis hanya melihat properti miliknya.
    Route::resource('properties', PropertyController::class)->except(['destroy']);
    Route::resource('properties.room-types', RoomTypeController::class)->shallow()->except(['index', 'show']);
    Route::resource('properties.rooms', RoomController::class)->shallow()->except(['index', 'show']);

    Route::get('properties/{property}/rooms-bulk', [RoomBulkController::class, 'create'])->name('rooms-bulk.create');
    Route::post('properties/{property}/rooms-bulk', [RoomBulkController::class, 'store'])->name('rooms-bulk.store');

    Route::resource('users', UserController::class)->except(['show', 'destroy']);
});
