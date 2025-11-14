# Library Management System - Quick Start Guide

## 🚀 Getting Started

### Step 1: Ensure Database is Ready

```bash
# Run migrations and seeders
php artisan migrate:fresh --seed
```

This will create:
- All database tables
- Three roles (Admin, Staff, Student)
- Sample users for each role
- Sample data (if available)

### Step 2: Start the Development Server

```bash
php artisan serve
```

The application will be available at: `http://localhost:8000`

### Step 3: Test Role-Based Access

#### Test as Admin
1. Navigate to `http://localhost:8000`
2. Click "Log in"
3. Use credentials:
   - Email: `admin@library.com`
   - Password: `password`
4. You should be redirected to `/admin/dashboard`
5. Check the sidebar - you should see:
   - Dashboard
   - Management (Books, Categories, Members, Loans, Returns, Users & Roles)
   - Loaning Reports
   - User menu with Profile, Notifications, Log Out

#### Test as Staff
1. Log out
2. Log in with:
   - Email: `staff@library.com`
   - Password: `password`
3. You should be redirected to `/staff/dashboard`
4. Check the sidebar - you should see:
   - Dashboard
   - Management (Books, Categories, Members, Loans, Returns) - NO Users & Roles
   - Loaning Reports
   - User menu with Profile, Notifications, Log Out

#### Test as Student
1. Log out
2. Log in with:
   - Email: `student@library.com`
   - Password: `password`
3. You should be redirected to `/student/dashboard`
4. Check the sidebar - you should see:
   - Dashboard
   - Information (Books, Categories)
   - My Loans (Loan Requests)
   - User menu with Profile, Notifications, Log Out

## ✅ What's Working Now

### 1. Role-Based Navigation
- ✅ Sidebar automatically changes based on user role
- ✅ Different menu items for Admin, Staff, and Student
- ✅ Proper route protection with middleware

### 2. Dashboard Views
- ✅ Admin Dashboard with statistics and recent activity
- ✅ Staff Dashboard with statistics and recent activity
- ✅ Student Dashboard with personal loan information

### 3. Automatic Redirects
- ✅ After login, users are redirected to their role-specific dashboard
- ✅ Clicking "Dashboard" in navigation goes to correct dashboard

### 4. Database Integration
- ✅ All dashboards pull real data from database
- ✅ Statistics are calculated from actual records
- ✅ Recent activity shows actual loans and returns

## 🔍 Testing Checklist

### Navigation Tests
- [ ] Admin can see all menu items including "Users & Roles"
- [ ] Staff can see all menu items EXCEPT "Users & Roles"
- [ ] Student can only see Books, Categories, and Loan Requests
- [ ] Clicking menu items shows correct URLs (even if pages don't exist yet)

### Dashboard Tests
- [ ] Admin dashboard shows statistics (may be 0 if no data)
- [ ] Staff dashboard shows statistics (may be 0 if no data)
- [ ] Student dashboard shows personal information
- [ ] Quick action buttons have correct links

### Role Protection Tests
- [ ] Try accessing `/admin/dashboard` as Staff - should get 403 error
- [ ] Try accessing `/admin/dashboard` as Student - should get 403 error
- [ ] Try accessing `/staff/dashboard` as Student - should get 403 error
- [ ] Try accessing `/student/dashboard` as Admin - should get 403 error

### Redirect Tests
- [ ] After login as Admin, redirected to `/admin/dashboard`
- [ ] After login as Staff, redirected to `/staff/dashboard`
- [ ] After login as Student, redirected to `/student/dashboard`
- [ ] Clicking "Dashboard" link goes to correct dashboard

## 🐛 Expected Errors (Normal)

When clicking on menu items, you'll see 404 errors because the views don't exist yet. This is expected! The following routes will show 404:

### Admin Routes (Not Yet Created)
- `/admin/books` - Books management
- `/admin/categories` - Categories management
- `/admin/members` - Members management
- `/admin/loans` - Loans management
- `/admin/returns` - Returns management
- `/admin/users` - Users & Roles management
- `/admin/reports/loaning` - Reports
- `/admin/notifications` - Notifications

### Staff Routes (Not Yet Created)
- `/staff/books` - Books management
- `/staff/categories` - Categories management
- `/staff/members` - Members (view only)
- `/staff/loans` - Loans management
- `/staff/returns` - Returns management
- `/staff/reports/loaning` - Reports
- `/staff/notifications` - Notifications

### Student Routes (Not Yet Created)
- `/student/books` - Browse books
- `/student/categories` - Browse categories
- `/student/loans` - My loan requests
- `/student/notifications` - Notifications

## 📊 Adding Sample Data

To test with actual data, you can manually add records through Tinker:

```bash
php artisan tinker
```

### Add a Category
```php
\App\Models\Category::create(['name' => 'Fiction']);
\App\Models\Category::create(['name' => 'Science']);
\App\Models\Category::create(['name' => 'History']);
```

### Add a Book
```php
\App\Models\Book::create([
    'isbn' => '978-0-123456-78-9',
    'title' => 'Laravel for Beginners',
    'writer' => 'John Doe',
    'publisher' => 'Tech Books Publishing',
    'publication_year' => 2024,
    'id_category' => 1,
    'stock' => 5,
    'location' => 'Shelf A-1'
]);
```

### Add a Member
```php
\App\Models\Member::create([
    'nim' => '2024001',
    'name' => 'Jane Smith',
    'major' => 'Computer Science',
    'no_hp' => '081234567890',
    'email' => 'jane@example.com',
    'address' => '123 Main Street'
]);
```

### Link Student User to Member
```php
$user = \App\Models\User::where('email', 'student@library.com')->first();
$user->nim = '2024001';
$user->save();
```

### Create a Loan
```php
\App\Models\Loan::create([
    'date_loan' => now(),
    'nim' => '2024001',
    'return_date' => now()->addDays(7),
    'loan_status' => 'approved',
    'id_user' => 1 // Admin user ID
]);
```

### Add Books to Loan
```php
\App\Models\LoaningDetail::create([
    'loan_id' => 1,
    'book_id' => 1,
    'amount' => 1
]);
```

After adding this data, refresh the dashboards to see the statistics update!

## 🎯 Next Development Steps

1. **Create Books Management Views** (Admin & Staff)
   - Index page with list of all books
   - Create form to add new books
   - Edit form to update books
   - Show page for book details
   - Delete functionality

2. **Create Categories Management Views** (Admin & Staff)
   - Similar CRUD operations as books

3. **Create Members Management Views** (Admin only)
   - List all members
   - Create member (also creates user account)
   - Edit member information
   - View member details

4. **Create Loans Management Views** (Admin & Staff)
   - List all loan requests
   - Create loan for any member
   - Approve/reject loan requests
   - View loan details

5. **Create Returns Management Views** (Admin & Staff)
   - List all returns
   - Process return with late fee calculation
   - View return details

6. **Create Student Views**
   - Browse books catalog
   - Browse categories
   - Request new loan
   - View loan history

7. **Create User & Role Management** (Admin only)
   - Manage users
   - Manage roles
   - Assign permissions

8. **Create Reports & Notifications**
   - Loaning reports
   - Notification system

## 💡 Tips

1. **Check Logs**: If something doesn't work, check `storage/logs/laravel.log`
2. **Clear Cache**: If routes don't work, try `php artisan route:clear`
3. **Check Roles**: Verify user roles with `php artisan tinker` then `User::find(1)->getRoleNames()`
4. **Database Issues**: Run `php artisan migrate:fresh --seed` to reset everything

## 📞 Troubleshooting

### Issue: 404 on Dashboard
**Solution**: Make sure you've included the library routes in `routes/web.php`

### Issue: 403 Forbidden
**Solution**: Check if the user has the correct role assigned

### Issue: Sidebar Not Showing
**Solution**: Clear view cache with `php artisan view:clear`

### Issue: No Statistics on Dashboard
**Solution**: Add sample data using Tinker (see above)

### Issue: Login Redirects to Wrong Dashboard
**Solution**: Check the role assignment in database

## 🎉 Success Indicators

You'll know everything is working correctly when:
- ✅ Each role sees different navigation menus
- ✅ Dashboards show role-appropriate information
- ✅ Statistics display correctly (even if 0)
- ✅ Quick action buttons have correct URLs
- ✅ Role protection prevents unauthorized access
- ✅ Automatic redirects work after login

## 📚 Documentation References

- Main Implementation: `LIBRARY_VIEWS_IMPLEMENTATION.md`
- TODO List: `LIBRARY_VIEWS_TODO.md`
- User Credentials: `LIBRARY_USERS_CREDENTIALS.md`
- Database Schema: `LIBRARY_DATABASE_SCHEMA.md`
- Roles Guide: `ROLES_USAGE_GUIDE.md`

---

**Current Status**: Foundation Complete ✅
**Next Phase**: CRUD Views Implementation 🔄
