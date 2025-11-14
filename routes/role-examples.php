<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Role-Based Route Examples
|--------------------------------------------------------------------------
|
| These are example routes demonstrating how to use role middleware.
| Uncomment and modify as needed for your application.
|
*/

// Admin-only routes
// Route::middleware(['auth', 'role:Admin'])->group(function () {
//     Route::get('/admin/dashboard', function () {
//         return view('admin.dashboard');
//     })->name('admin.dashboard');
//     
//     Route::get('/admin/users', function () {
//         return view('admin.users');
//     })->name('admin.users');
// });

// Staff-only routes
// Route::middleware(['auth', 'role:Staff'])->group(function () {
//     Route::get('/staff/panel', function () {
//         return view('staff.panel');
//     })->name('staff.panel');
// });

// Student-only routes
// Route::middleware(['auth', 'role:Student'])->group(function () {
//     Route::get('/student/portal', function () {
//         return view('student.portal');
//     })->name('student.portal');
// });

// Multiple roles - Admin OR Staff can access
// Route::middleware(['auth', 'role:Admin|Staff'])->group(function () {
//     Route::get('/management/reports', function () {
//         return view('management.reports');
//     })->name('management.reports');
// });
