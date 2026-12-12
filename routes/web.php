<?php

use App\Http\Controllers\Api\AvLogController;
use App\Http\Controllers\Api\EmployeeController;
use App\Http\Controllers\Api\InventoryController;
use App\Http\Controllers\Api\KioskController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\RoomScheduleController;
use App\Http\Controllers\Api\ShiftController;
use App\Http\Controllers\Api\StaffScheduleController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\AuthController;
use App\Support\Calendars;
use Illuminate\Support\Facades\Route;

/*
| Each app is a page (a layout whose JavaScript draws the tabs) plus a JSON
| API under <app>/api/. Page URLs are the original ones. Every API needs a
| login and the app's permission, except the public kiosk feed.
*/

$rooms = implode('|', array_keys(Calendars::ROOMS));
$staff = implode('|', array_keys(Calendars::STAFF));

Route::middleware('guest')->group(function () {
    Route::get('login', [AuthController::class, 'show'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:login');
});
Route::get('logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// For display screens outside the rooms: public, read-only.
Route::get('roomschedule/api/kiosk', KioskController::class)->middleware('throttle:60,1');

Route::middleware('auth')->group(function () use ($rooms, $staff) {
    Route::view('/', 'pages.tempindex')->name('home');

    Route::middleware('permission:acc_room')->group(function () use ($rooms) {
        Route::redirect('roomschedule', 'roomschedule/classroom');
        Route::view('roomschedule/{tab}', 'layouts.roomschedule')->where('tab', $rooms);

        Route::get('roomschedule/api/{calendar}', [RoomScheduleController::class, 'index'])->where('calendar', $rooms);
        Route::get('roomschedule/api/{calendar}/rooms', [RoomScheduleController::class, 'rooms'])->where('calendar', $rooms);
        Route::post('roomschedule/api/{calendar}', [RoomScheduleController::class, 'store'])->where('calendar', $rooms);
        Route::put('roomschedule/api/{calendar}/{id}', [RoomScheduleController::class, 'update'])->where('calendar', $rooms)->whereNumber('id');
        Route::delete('roomschedule/api/{calendar}/{id}', [RoomScheduleController::class, 'destroy'])->where('calendar', $rooms)->whereNumber('id');
    });

    Route::middleware('permission:acc_avlog')->group(function () use ($rooms) {
        Route::redirect('avlog', 'avlog/classroom');
        Route::view('avlog/{tab}', 'layouts.avlog')->where('tab', $rooms);

        Route::get('avlog/api/ceasrooms', [AvLogController::class, 'rooms']);
        Route::get('avlog/api/avlog', [AvLogController::class, 'index']);
        Route::post('avlog/api/avlog', [AvLogController::class, 'store']);
    });

    Route::middleware('permission:acc_inv')->group(function () {
        Route::redirect('inventory', 'inventory/currentinventory');
        Route::view('inventory/{tab}', 'layouts.inventory')->where('tab', 'currentinventory|vieworders|placeorder|viewlog');

        Route::get('inventory/api/items', [InventoryController::class, 'index']);
        Route::post('inventory/api/items', [InventoryController::class, 'store']);
        Route::put('inventory/api/items/{item}', [InventoryController::class, 'update']);
        Route::delete('inventory/api/items/{item}', [InventoryController::class, 'destroy']);
        Route::get('inventory/api/vendors', [InventoryController::class, 'vendors']);
        Route::get('inventory/api/log', [InventoryController::class, 'log']);
        Route::post('inventory/api/log', [InventoryController::class, 'storeLog']);
        Route::get('inventory/api/orders', [OrderController::class, 'index']);
        Route::post('inventory/api/orders', [OrderController::class, 'store']);
        Route::put('inventory/api/orders/{order}', [OrderController::class, 'update']);
    });

    Route::middleware('permission:acc_emp')->group(function () use ($staff) {
        Route::redirect('employee', 'employee/myhours');
        // The original's Timesheet tab was never built, so it's left out.
        Route::view('employee/{tab}', 'layouts.employee')->where('tab', 'myhours|'.$staff);

        Route::get('employee/api/viewabletabs', [EmployeeController::class, 'viewableTabs']);
        Route::get('employee/api/userpermissions', [EmployeeController::class, 'permissions']);

        Route::get('employee/api/payperiod', [ShiftController::class, 'payPeriod']);
        Route::get('employee/api/servertime', [ShiftController::class, 'serverTime']);
        Route::get('employee/api/usershifts', [ShiftController::class, 'index']);
        Route::post('employee/api/usershift', [ShiftController::class, 'clockIn']);
        Route::put('employee/api/usershift', [ShiftController::class, 'clockOut']);

        Route::get('employee/api/endofnextsemester', [StaffScheduleController::class, 'endOfNextSemester']);
        Route::get('employee/api/{schedule}info', [StaffScheduleController::class, 'people'])->where('schedule', $staff);
        Route::get('employee/api/{schedule}', [StaffScheduleController::class, 'index'])->where('schedule', $staff);

        Route::middleware('permission:acc_crud_schedule')->group(function () use ($staff) {
            Route::post('employee/api/{schedule}', [StaffScheduleController::class, 'store'])->where('schedule', $staff);
            Route::put('employee/api/{schedule}/{id}', [StaffScheduleController::class, 'update'])->where('schedule', $staff)->whereNumber('id');
            Route::delete('employee/api/{schedule}/{id}', [StaffScheduleController::class, 'destroy'])->where('schedule', $staff)->whereNumber('id');
        });
    });

    Route::middleware('permission:acc_useradm')->group(function () {
        Route::redirect('useradmin', 'useradmin/userlist');
        Route::view('useradmin/userlist', 'layouts.useradmin');

        Route::get('useradmin/api/users', [UserController::class, 'index']);
        Route::post('useradmin/api/users', [UserController::class, 'store']);
        Route::put('useradmin/api/users/{user}', [UserController::class, 'update']);
        Route::delete('useradmin/api/users/{user}', [UserController::class, 'destroy']);
        Route::get('useradmin/api/userstype', [UserController::class, 'positions']);
    });
});
