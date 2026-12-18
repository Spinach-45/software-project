<?php

use App\Http\Controllers\Admin\CourseAdminController;
use App\Http\Controllers\Admin\ItemController;
use App\Http\Controllers\Admin\ReservationReviewController;
use App\Http\Controllers\Admin\RoomController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\ReapplyController;
use App\Http\Controllers\Courses\CourseController;
use App\Http\Controllers\Reservations\ReservationController;
use App\Http\Controllers\Spaces\SpaceController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');

// 網址裡的編號只接受數字（太長或不是數字就回 404，不要讓資料庫報錯）
Route::patterns(array_fill_keys(['room', 'user', 'reservation', 'course'], '[0-9]{1,9}'));

/*
| 共用：帳號
*/
Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    // 同一個 IP 每分鐘最多試 10 次，避免猜密碼
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

    // 註冊只能透過 Google
    Route::get('/auth/google', [GoogleAuthController::class, 'redirect'])->name('auth.google.redirect');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');
    Route::get('/auth/google/register', [GoogleAuthController::class, 'showRegister'])->name('auth.google.register');
    Route::post('/auth/google/register', [GoogleAuthController::class, 'register']);

    // 被退回的人登入後到這裡看原因、重新申請
    Route::get('/reapply', [ReapplyController::class, 'show'])->name('reapply');
    Route::post('/reapply', [ReapplyController::class, 'store']);
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// 用密碼登入的帳號修改自己的密碼
Route::middleware('auth')->group(function () {
    Route::get('/password', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('/password', [PasswordController::class, 'update'])->middleware('throttle:10,1')->name('password.update');
});

/*
| 模組一：管院空間查詢（不須登入）
*/
Route::get('/spaces', [SpaceController::class, 'index'])->name('spaces.index');
Route::get('/spaces/map', [SpaceController::class, 'map'])->name('spaces.map');
Route::get('/spaces/usage', [SpaceController::class, 'usage'])->name('spaces.usage');
Route::get('/spaces/{room}', [SpaceController::class, 'show'])->name('spaces.show');

Route::middleware('auth')->group(function () {
    /*
    | 模組二：空間/物品預約借用（登入）
    */
    Route::get('/reservations', [ReservationController::class, 'index'])->name('reservations.index');
    Route::get('/reservations/week', [ReservationController::class, 'week'])->name('reservations.week');
    Route::get('/reservations/create', [ReservationController::class, 'create'])->name('reservations.create');
    Route::post('/reservations', [ReservationController::class, 'store'])->name('reservations.store');
    Route::get('/reservations/items-left', [ReservationController::class, 'itemsLeft'])->name('reservations.items-left');
    Route::patch('/reservations/{reservation}/cancel', [ReservationController::class, 'cancel'])->name('reservations.cancel');

    /*
    | 模組三：志願排課（老師、管理員）
    */
    Route::middleware('role:teacher,admin')->group(function () {
        Route::get('/courses/calendar', [CourseController::class, 'calendar'])->name('courses.calendar');
        Route::get('/courses/room-schedule', [CourseController::class, 'roomSchedule'])->name('courses.room-schedule');
        Route::resource('courses', CourseController::class)->except('show');
    });

    /*
    | 管理員
    */
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        // 共用：帳號審核
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::patch('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::post('/users/mail-test', [UserController::class, 'mailTest'])->name('users.mail-test');

        // 模組一：教室資料管理
        Route::resource('rooms', RoomController::class)->except('show');

        // 模組二：可借用設備與總數量
        Route::resource('items', ItemController::class)->only(['index', 'store', 'update', 'destroy']);

        // 模組二：預約審核、借出、歸還
        Route::get('/reservations', [ReservationReviewController::class, 'index'])->name('reservations.index');
        Route::patch('/reservations/{reservation}/review', [ReservationReviewController::class, 'review'])->name('reservations.review');
        Route::patch('/reservations/{reservation}/checkout', [ReservationReviewController::class, 'checkout'])->name('reservations.checkout');
        Route::patch('/reservations/{reservation}/return', [ReservationReviewController::class, 'return'])->name('reservations.return');

        // 模組三：課程管理
        Route::get('/courses', [CourseAdminController::class, 'index'])->name('courses.index');
        Route::get('/courses/conflicts', [CourseAdminController::class, 'conflicts'])->name('courses.conflicts');
        Route::patch('/courses/{course}/move', [CourseAdminController::class, 'move'])->name('courses.move');
    });
});
