# Library Management System - User Credentials

## Default Users Created

The system has been seeded with 3 default users for testing and initial setup:

---

### 1. Admin User

**Role:** Administrator (Full system access)

**Credentials:**
- **Username:** `admin`
- **Email:** `admin@library.com` (verified)
- **Password:** `password`
- **Full Name:** Admin User
- **Status:** Active
- **NIM:** None (not a library member)

**Permissions:**
- Full access to all system features
- Can manage users, books, categories
- Can approve/reject loans
- Can process returns
- Can view all reports

---

### 2. Staff User

**Role:** Staff (Library staff access)

**Credentials:**
- **Username:** `staff`
- **Email:** `staff@library.com` (verified)
- **Password:** `password`
- **Full Name:** Staff User
- **Status:** Active
- **NIM:** None (not a library member)

**Permissions:**
- Can manage books and categories
- Can approve/reject loans
- Can process returns
- Can view reports
- Cannot manage users or system settings

---

### 3. Student User

**Role:** Student (Library member)

**Credentials:**
- **Username:** `student`
- **Email:** `student@library.com` (verified)
- **Password:** `password`
- **Full Name:** John Student
- **Status:** Active
- **NIM:** `2024001` (linked to member record)

**Member Details:**
- **Major:** Computer Science
- **Phone:** 081234567890
- **Address:** 123 Student Street, Campus Area

**Permissions:**
- Can browse books
- Can request loans
- Can view own loan history
- Can view own profile
- Cannot access admin features

---

## How to Login

### Web Application
```
URL: http://your-domain.com/login
Username: admin (or staff, or student)
Password: password
```

### API Authentication
```bash
# Example using curl
curl -X POST http://your-domain.com/api/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "admin@library.com",
    "password": "password"
  }'
```

---

## Security Notes

⚠️ **IMPORTANT:** These are default credentials for development/testing purposes only.

**Before deploying to production:**

1. **Change all default passwords** immediately
2. **Use strong passwords** (minimum 12 characters, mixed case, numbers, symbols)
3. **Enable two-factor authentication** for admin and staff accounts
4. **Review and adjust role permissions** as needed
5. **Delete or disable test accounts** that are not needed

---

## How to Create Additional Users

### Using Seeder (Recommended for bulk creation)

Create a new seeder or modify the existing one:

```php
// database/seeders/LibraryUserSeeder.php
$user = User::create([
    'username' => 'newuser',
    'full_name' => 'New User Name',
    'name' => 'New User',
    'email' => 'newuser@library.com',
    'password' => Hash::make('password'),
    'id_role' => $role->id,
    'nim' => null, // or member NIM if student
    'status' => 'active'
]);
$user->assignRole('role-name');
```

Then run:
```bash
php artisan db:seed --class=LibraryUserSeeder
```

### Using Tinker (For quick testing)

```bash
php artisan tinker
```

```php
// Create a member first (for students)
$member = \App\Models\Member::create([
    'nim' => '2024002',
    'name' => 'Jane Doe',
    'major' => 'Information Systems',
    'no_hp' => '081234567891',
    'email' => 'jane@example.com',
    'address' => '456 Campus Road'
]);

// Create the user
$user = \App\Models\User::create([
    'username' => 'jane',
    'full_name' => 'Jane Doe',
    'name' => 'Jane',
    'email' => 'jane@example.com',
    'password' => bcrypt('password'),
    'nim' => $member->nim,
    'status' => 'active'
]);

// Assign role
$user->assignRole('student');
```

### Using Registration Form (If enabled)

If you have a registration form, users can self-register with the student role, and admin can approve/assign roles later.

---

## Role Management

### Available Roles

The system uses Spatie Permission package with these default roles:

1. **admin** - Full system access
2. **staff** - Library staff operations
3. **student** - Library member access

### Checking User Roles

```php
// Check if user has a role
if ($user->hasRole('admin')) {
    // User is admin
}

// Check if user has any of the roles
if ($user->hasAnyRole(['admin', 'staff'])) {
    // User is admin or staff
}

// Get user's roles
$roles = $user->getRoleNames(); // Returns collection
```

### Assigning Roles

```php
// Assign a role
$user->assignRole('admin');

// Assign multiple roles
$user->assignRole(['admin', 'staff']);

// Remove a role
$user->removeRole('student');

// Sync roles (removes all other roles)
$user->syncRoles(['admin']);
```

---

## Resetting Passwords

### Via Tinker

```bash
php artisan tinker
```

```php
$user = \App\Models\User::where('username', 'admin')->first();
$user->password = bcrypt('new-password');
$user->save();
```

### Via Command Line

Create a custom artisan command or use tinker as shown above.

---

## Testing the Users

You can test the created users using the provided test script:

```bash
php test_library_database.php
```

Or manually test login functionality through your application's login page.

---

## Database Verification

To verify users in the database:

```bash
# View all users
php artisan tinker --execute="\App\Models\User::all(['username', 'email', 'status'])"

# View users with roles
php artisan tinker --execute="\App\Models\User::with('roles')->get()"

# View student user with member details
php artisan tinker --execute="\App\Models\User::with('member')->where('username', 'student')->first()"
```

---

## Support

For issues or questions about user management:
1. Check the Laravel documentation: https://laravel.com/docs/authentication
2. Check Spatie Permission documentation: https://spatie.be/docs/laravel-permission
3. Review the `LIBRARY_DATABASE_SCHEMA.md` for database structure
4. Review the `LIBRARY_IMPLEMENTATION_SUMMARY.md` for system overview
