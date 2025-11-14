# Roles Usage Guide

## Overview
Three roles have been successfully created and tested in your Laravel application:
- **Admin**
- **Staff**
- **Student**

## Available Roles

### 1. Admin Role
- Highest level of access
- Typically used for system administrators

### 2. Staff Role
- Mid-level access
- Typically used for employees or moderators

### 3. Student Role
- Basic level access
- Typically used for regular users or students

## How to Use Roles

### Assigning Roles to Users

```php
// Assign a single role
$user->assignRole('Admin');

// Assign multiple roles
$user->assignRole(['Staff', 'Student']);

// Or using array
$user->syncRoles(['Admin']);
```

### Checking User Roles

```php
// Check if user has a specific role
if ($user->hasRole('Admin')) {
    // User is an admin
}

// Check if user has any of the given roles
if ($user->hasAnyRole(['Admin', 'Staff'])) {
    // User is either admin or staff
}

// Check if user has all of the given roles
if ($user->hasAllRoles(['Staff', 'Student'])) {
    // User has both staff and student roles
}

// Get all user roles
$roles = $user->getRoleNames(); // Returns collection of role names
```

### Removing Roles

```php
// Remove a single role
$user->removeRole('Student');

// Remove multiple roles
$user->removeRole(['Staff', 'Student']);

// Remove all roles and assign new ones
$user->syncRoles(['Admin']);
```

## Protecting Routes with Roles

### Using Middleware in routes/web.php

```php
// Protect a route - only Admin can access
Route::get('/admin/dashboard', function () {
    return view('admin.dashboard');
})->middleware(['auth', 'role:Admin']);

// Multiple roles - Admin OR Staff can access
Route::get('/staff/panel', function () {
    return view('staff.panel');
})->middleware(['auth', 'role:Admin|Staff']);

// Group routes with role middleware
Route::middleware(['auth', 'role:Admin'])->group(function () {
    Route::get('/admin/users', [UserController::class, 'index']);
    Route::get('/admin/settings', [SettingsController::class, 'index']);
});
```

### Using in Controllers

```php
public function __construct()
{
    $this->middleware('role:Admin');
    // or
    $this->middleware('role:Admin|Staff');
}
```

### Using in Blade Templates

```blade
@role('Admin')
    <a href="/admin/dashboard">Admin Dashboard</a>
@endrole

@hasanyrole('Admin|Staff')
    <a href="/staff/panel">Staff Panel</a>
@endhasanyrole

@unlessrole('Student')
    <p>This is hidden from students</p>
@endunlessrole
```

### Using in Livewire/Volt Components

```php
use Livewire\Volt\Component;

new class extends Component {
    public function mount()
    {
        // Check role in component
        if (!auth()->user()->hasRole('Admin')) {
            abort(403, 'Unauthorized');
        }
    }
}
```

## Direct Authorization Checks

```php
// In controllers or anywhere in your code
if (auth()->user()->hasRole('Admin')) {
    // Admin-specific logic
}

// Using Gate
Gate::define('manage-users', function ($user) {
    return $user->hasRole('Admin');
});

// Then use it
if (Gate::allows('manage-users')) {
    // User can manage users
}
```

## Database Structure

The roles are stored in the following tables:
- `roles` - Contains all available roles
- `model_has_roles` - Pivot table linking users to roles
- `permissions` - For future permission management
- `role_has_permissions` - For linking permissions to roles

## Testing Results

All role functionality has been thoroughly tested:
- ✅ Role creation (Admin, Staff, Student)
- ✅ Role assignment to users
- ✅ Multiple role assignment
- ✅ Role checking (hasRole, hasAnyRole)
- ✅ Role removal
- ✅ Edge cases (non-existent roles, users without roles)
- ✅ Database persistence

## Next Steps

To implement role-based access control in your application:

1. **Add role middleware to routes** that need protection
2. **Use role checks in Blade templates** to show/hide UI elements
3. **Implement role checks in controllers** for business logic
4. **Consider adding permissions** for more granular control (optional)

## Example Implementation

Here's a complete example of protecting the dashboard with roles:

```php
// routes/web.php
Route::view('dashboard', 'dashboard')
    ->middleware(['auth', 'verified', 'role:Admin|Staff'])
    ->name('dashboard');

// Only students can access student portal
Route::view('student/portal', 'student.portal')
    ->middleware(['auth', 'verified', 'role:Student'])
    ->name('student.portal');
```

## Seeding Roles

The roles are automatically seeded when you run:
```bash
php artisan db:seed
```

Or specifically:
```bash
php artisan db:seed --class=RoleSeeder
```

The seeder uses `firstOrCreate` to prevent duplicate roles, so it's safe to run multiple times.
