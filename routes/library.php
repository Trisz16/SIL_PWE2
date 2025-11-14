<?php

use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

/*
|--------------------------------------------------------------------------
| Library Management Routes
|--------------------------------------------------------------------------
|
| Here are the routes for the library management system, organized by role.
| Each role (Admin, Staff, Student) has its own set of routes with
| appropriate middleware protection.
|
*/

// ============================================================================
// ADMIN ROUTES - Full Access
// ============================================================================
Route::middleware(['auth', 'verified', 'role:Admin'])->prefix('admin')->name('admin.')->group(function () {
    
    // Dashboard
    Volt::route('dashboard', 'admin.dashboard')->name('dashboard');
    
    // Books Management
    Route::prefix('books')->name('books.')->group(function () {
        Volt::route('/', 'admin.books.index')->name('index');
        Volt::route('/create', 'admin.books.create')->name('create');
        Volt::route('/{book}', 'admin.books.show')->name('show');
        Volt::route('/{book}/edit', 'admin.books.edit')->name('edit');
    });
    
    // Categories Management
    Route::prefix('categories')->name('categories.')->group(function () {
        Volt::route('/', 'admin.categories.index')->name('index');
        Volt::route('/create', 'admin.categories.create')->name('create');
        Volt::route('/{category}', 'admin.categories.show')->name('show');
        Volt::route('/{category}/edit', 'admin.categories.edit')->name('edit');
    });
    
    // Members Management
    Route::prefix('members')->name('members.')->group(function () {
        Volt::route('/', 'admin.members.index')->name('index');
        Volt::route('/create', 'admin.members.create')->name('create');
        Volt::route('/{member}', 'admin.members.show')->name('show');
        Volt::route('/{member}/edit', 'admin.members.edit')->name('edit');
    });
    
    // Loans Management
    Route::prefix('loans')->name('loans.')->group(function () {
        Volt::route('/', 'admin.loans.index')->name('index');
        Volt::route('/create', 'admin.loans.create')->name('create');
        Volt::route('/{loan}', 'admin.loans.show')->name('show');
    });
    
    // Returns Management
    Route::prefix('returns')->name('returns.')->group(function () {
        Volt::route('/', 'admin.returns.index')->name('index');
        Volt::route('/create', 'admin.returns.create')->name('create');
        Volt::route('/{return}', 'admin.returns.show')->name('show');
    });
    
    // Users & Roles Management
    Route::prefix('users')->name('users.')->group(function () {
        Volt::route('/', 'admin.users.index')->name('index');
        Volt::route('/create', 'admin.users.create')->name('create');
        Volt::route('/{user}', 'admin.users.show')->name('show');
        Volt::route('/{user}/edit', 'admin.users.edit')->name('edit');
        Volt::route('/{user}/roles', 'admin.users.manage-roles')->name('manage-roles');
    });
    
    // Roles Management
    Route::prefix('roles')->name('roles.')->group(function () {
        Volt::route('/', 'admin.roles.index')->name('index');
        Volt::route('/create', 'admin.roles.create')->name('create');
        Volt::route('/{role}/edit', 'admin.roles.edit')->name('edit');
        Volt::route('/{role}/permissions', 'admin.roles.permissions')->name('permissions');
    });
    
    // Reports
    Route::prefix('reports')->name('reports.')->group(function () {
        Volt::route('/loaning', 'admin.reports.loaning')->name('loaning');
    });
    
    // Notifications
    Volt::route('/notifications', 'admin.notifications.index')->name('notifications.index');
});

// ============================================================================
// STAFF ROUTES - Limited Access (No User/Role Management)
// ============================================================================
Route::middleware(['auth', 'verified', 'role:Staff'])->prefix('staff')->name('staff.')->group(function () {
    
    // Dashboard
    Volt::route('dashboard', 'staff.dashboard')->name('dashboard');
    
    // Books Management (Full CRUD)
    Route::prefix('books')->name('books.')->group(function () {
        Volt::route('/', 'staff.books.index')->name('index');
        Volt::route('/create', 'staff.books.create')->name('create');
        Volt::route('/{book}', 'staff.books.show')->name('show');
        Volt::route('/{book}/edit', 'staff.books.edit')->name('edit');
    });
    
    // Categories Management (Full CRUD)
    Route::prefix('categories')->name('categories.')->group(function () {
        Volt::route('/', 'staff.categories.index')->name('index');
        Volt::route('/create', 'staff.categories.create')->name('create');
        Volt::route('/{category}', 'staff.categories.show')->name('show');
        Volt::route('/{category}/edit', 'staff.categories.edit')->name('edit');
    });
    
    // Members (View Only)
    Route::prefix('members')->name('members.')->group(function () {
        Volt::route('/', 'staff.members.index')->name('index');
        Volt::route('/{member}', 'staff.members.show')->name('show');
    });
    
    // Loans Management (Full Access)
    Route::prefix('loans')->name('loans.')->group(function () {
        Volt::route('/', 'staff.loans.index')->name('index');
        Volt::route('/create', 'staff.loans.create')->name('create');
        Volt::route('/{loan}', 'staff.loans.show')->name('show');
    });
    
    // Returns Management (Full Access)
    Route::prefix('returns')->name('returns.')->group(function () {
        Volt::route('/', 'staff.returns.index')->name('index');
        Volt::route('/create', 'staff.returns.create')->name('create');
        Volt::route('/{return}', 'staff.returns.show')->name('show');
    });
    
    // Reports
    Route::prefix('reports')->name('reports.')->group(function () {
        Volt::route('/loaning', 'staff.reports.loaning')->name('loaning');
    });
    
    // Notifications
    Volt::route('/notifications', 'staff.notifications.index')->name('notifications.index');
});

// ============================================================================
// STUDENT ROUTES - Self-Service Access
// ============================================================================
Route::middleware(['auth', 'verified', 'role:Student'])->prefix('student')->name('student.')->group(function () {
    
    // Dashboard
    Volt::route('dashboard', 'student.dashboard')->name('dashboard');
    
    // Books (Browse Only)
    Route::prefix('books')->name('books.')->group(function () {
        Volt::route('/', 'student.books.index')->name('index');
        Volt::route('/{book}', 'student.books.show')->name('show');
    });
    
    // Categories (Browse Only)
    Route::prefix('categories')->name('categories.')->group(function () {
        Volt::route('/', 'student.categories.index')->name('index');
        Volt::route('/{category}', 'student.categories.show')->name('show');
    });
    
    // Loan Requests (Own Loans Only)
    Route::prefix('loans')->name('loans.')->group(function () {
        Volt::route('/', 'student.loans.index')->name('index');
        Volt::route('/create', 'student.loans.create')->name('create');
        Volt::route('/{loan}', 'student.loans.show')->name('show');
    });
    
    // Notifications
    Volt::route('/notifications', 'student.notifications.index')->name('notifications.index');
});
