# Library Management System - Database Schema Documentation

## Overview
This document describes the complete database schema for the Library Management System built with Laravel.

## Tables

### 1. Categories
Stores book categories/classifications.

**Table Name:** `categories`

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| id | BIGINT UNSIGNED | PRIMARY KEY, AUTO_INCREMENT | Unique identifier |
| name | VARCHAR(255) | NOT NULL | Category name |
| created_at | TIMESTAMP | NULLABLE | Record creation time |
| updated_at | TIMESTAMP | NULLABLE | Record update time |

**Model:** `App\Models\Category`

---

### 2. Members
Stores library member information.

**Table Name:** `members`

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| nim | VARCHAR(255) | PRIMARY KEY | Student/Member ID number |
| name | VARCHAR(255) | NOT NULL | Member's full name |
| major | VARCHAR(255) | NOT NULL | Member's major/department |
| no_hp | VARCHAR(255) | NOT NULL | Phone number |
| email | VARCHAR(255) | UNIQUE, NOT NULL | Email address |
| address | TEXT | NOT NULL | Physical address |
| created_at | TIMESTAMP | NULLABLE | Record creation time |
| updated_at | TIMESTAMP | NULLABLE | Record update time |
| deleted_at | TIMESTAMP | NULLABLE | Soft delete timestamp |

**Model:** `App\Models\Member`

**Notes:**
- Uses NIM (Student ID) as primary key instead of auto-increment ID
- Supports soft deletes for data retention

---

### 3. Books
Stores book inventory information.

**Table Name:** `books`

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| id | BIGINT UNSIGNED | PRIMARY KEY, AUTO_INCREMENT | Unique identifier |
| isbn | VARCHAR(255) | UNIQUE, NOT NULL | International Standard Book Number |
| title | VARCHAR(255) | NOT NULL | Book title |
| writer | VARCHAR(255) | NOT NULL | Author name |
| publisher | VARCHAR(255) | NOT NULL | Publisher name |
| publication_year | YEAR | NOT NULL | Year of publication |
| id_category | BIGINT UNSIGNED | FOREIGN KEY, NOT NULL | Reference to categories.id |
| stock | INTEGER | DEFAULT 0 | Available quantity |
| location | VARCHAR(255) | NULLABLE | Physical location in library |
| created_at | TIMESTAMP | NULLABLE | Record creation time |
| updated_at | TIMESTAMP | NULLABLE | Record update time |
| deleted_at | TIMESTAMP | NULLABLE | Soft delete timestamp |

**Foreign Keys:**
- `id_category` → `categories(id)` ON DELETE CASCADE

**Indexes:**
- `id_category` (for faster lookups)

**Model:** `App\Models\Book`

---

### 4. Users (Modified)
System users with authentication and library management capabilities.

**Table Name:** `users`

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| id | BIGINT UNSIGNED | PRIMARY KEY, AUTO_INCREMENT | Unique identifier |
| username | VARCHAR(255) | UNIQUE, NOT NULL | Login username |
| full_name | VARCHAR(255) | NOT NULL | User's full name |
| name | VARCHAR(255) | NOT NULL | Display name (existing) |
| email | VARCHAR(255) | UNIQUE, NOT NULL | Email address (existing) |
| email_verified_at | TIMESTAMP | NULLABLE | Email verification time (existing) |
| password | VARCHAR(255) | NOT NULL | Hashed password (existing) |
| id_role | BIGINT UNSIGNED | NULLABLE | Role identifier |
| nim | VARCHAR(255) | FOREIGN KEY, NULLABLE | Reference to members.nim |
| status | ENUM | DEFAULT 'active' | User status (active/inactive) |
| remember_token | VARCHAR(100) | NULLABLE | Remember me token (existing) |
| created_at | TIMESTAMP | NULLABLE | Record creation time |
| updated_at | TIMESTAMP | NULLABLE | Record update time |

**Foreign Keys:**
- `nim` → `members(nim)` ON DELETE SET NULL

**Indexes:**
- `nim` (for faster lookups)

**Model:** `App\Models\User`

**Notes:**
- Extends existing Laravel authentication
- Links to members table for library member users
- Uses Spatie Permission package for role management

---

### 5. Loans
Tracks book loan transactions.

**Table Name:** `loans`

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| id | BIGINT UNSIGNED | PRIMARY KEY, AUTO_INCREMENT | Unique identifier |
| date_loan | DATE | NOT NULL | Loan date |
| nim | VARCHAR(255) | FOREIGN KEY, NOT NULL | Reference to members.nim |
| return_date | DATE | NULLABLE | Expected return date |
| loan_status | ENUM | DEFAULT 'pending' | Status: pending, approved, returned, overdue |
| id_user | BIGINT UNSIGNED | FOREIGN KEY, NOT NULL | Admin/staff who confirmed loan |
| created_at | TIMESTAMP | NULLABLE | Record creation time |
| updated_at | TIMESTAMP | NULLABLE | Record update time |

**Foreign Keys:**
- `nim` → `members(nim)` ON DELETE CASCADE
- `id_user` → `users(id)` ON DELETE CASCADE

**Indexes:**
- `nim` (for faster lookups)
- `id_user` (for faster lookups)

**Model:** `App\Models\Loan`

---

### 6. Loaning Details
Stores individual books in each loan transaction.

**Table Name:** `loaning_details`

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| id | BIGINT UNSIGNED | PRIMARY KEY, AUTO_INCREMENT | Unique identifier |
| loan_id | BIGINT UNSIGNED | FOREIGN KEY, NOT NULL | Reference to loans.id |
| book_id | BIGINT UNSIGNED | FOREIGN KEY, NOT NULL | Reference to books.id |
| amount | INTEGER | DEFAULT 1 | Quantity of books |
| created_at | TIMESTAMP | NULLABLE | Record creation time |
| updated_at | TIMESTAMP | NULLABLE | Record update time |

**Foreign Keys:**
- `loan_id` → `loans(id)` ON DELETE CASCADE
- `book_id` → `books(id)` ON DELETE CASCADE

**Indexes:**
- `loan_id` (for faster lookups)
- `book_id` (for faster lookups)

**Model:** `App\Models\LoaningDetail`

---

### 7. Returns
Tracks book return transactions.

**Table Name:** `returns`

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| id | BIGINT UNSIGNED | PRIMARY KEY, AUTO_INCREMENT | Unique identifier |
| loan_id | BIGINT UNSIGNED | FOREIGN KEY, NOT NULL | Reference to loans.id |
| return_date | DATE | NOT NULL | Actual return date |
| day_late | INTEGER | DEFAULT 0 | Number of days late |
| charge | DECIMAL(10,2) | DEFAULT 0 | Late fee or damage charge |
| note | TEXT | NULLABLE | Additional notes |
| id_user | BIGINT UNSIGNED | FOREIGN KEY, NOT NULL | Admin/staff who confirmed return |
| created_at | TIMESTAMP | NULLABLE | Record creation time |
| updated_at | TIMESTAMP | NULLABLE | Record update time |

**Foreign Keys:**
- `loan_id` → `loans(id)` ON DELETE CASCADE
- `id_user` → `users(id)` ON DELETE CASCADE

**Indexes:**
- `loan_id` (for faster lookups)
- `id_user` (for faster lookups)

**Model:** `App\Models\ReturnModel`

**Notes:**
- Model named `ReturnModel` because `Return` is a reserved keyword in PHP
- Table name is still `returns`

---

## Entity Relationships

### One-to-Many Relationships

1. **Category → Books**
   - One category can have many books
   - `Category::books()` / `Book::category()`

2. **Member → Loans**
   - One member can have many loans
   - `Member::loans()` / `Loan::member()`

3. **User → Loans (as confirmer)**
   - One user can confirm many loans
   - `User::confirmedLoans()` / `Loan::confirmedBy()`

4. **User → Returns (as confirmer)**
   - One user can confirm many returns
   - `User::confirmedReturns()` / `ReturnModel::confirmedBy()`

5. **Loan → LoaningDetails**
   - One loan can have many loaning details
   - `Loan::loaningDetails()` / `LoaningDetail::loan()`

6. **Book → LoaningDetails**
   - One book can appear in many loaning details
   - `Book::loaningDetails()` / `LoaningDetail::book()`

### One-to-One Relationships

1. **Member → User**
   - One member can have one user account
   - `Member::user()` / `User::member()`

2. **Loan → Return**
   - One loan can have one return record
   - `Loan::return()` / `ReturnModel::loan()`

---

## Migration Order

The migrations must be run in this order due to foreign key dependencies:

1. `2025_01_14_000001_create_categories_table.php`
2. `2025_01_14_000002_create_members_table.php`
3. `2025_01_14_000003_create_books_table.php`
4. `2025_01_14_000004_add_library_fields_to_users_table.php`
5. `2025_01_14_000005_create_loans_table.php`
6. `2025_01_14_000006_create_loaning_details_table.php`
7. `2025_01_14_000007_create_returns_table.php`

---

## Running Migrations

To create all tables in the database:

```bash
php artisan migrate
```

To rollback all migrations:

```bash
php artisan migrate:rollback
```

To refresh all migrations (drop and recreate):

```bash
php artisan migrate:fresh
```

---

## Usage Examples

### Creating a Category
```php
$category = Category::create([
    'name' => 'Fiction'
]);
```

### Creating a Member
```php
$member = Member::create([
    'nim' => '2021001',
    'name' => 'John Doe',
    'major' => 'Computer Science',
    'no_hp' => '081234567890',
    'email' => 'john@example.com',
    'address' => '123 Main St'
]);
```

### Creating a Book
```php
$book = Book::create([
    'isbn' => '978-3-16-148410-0',
    'title' => 'Laravel Guide',
    'writer' => 'Jane Smith',
    'publisher' => 'Tech Books',
    'publication_year' => 2024,
    'id_category' => 1,
    'stock' => 5,
    'location' => 'Shelf A-1'
]);
```

### Creating a Loan
```php
$loan = Loan::create([
    'date_loan' => now(),
    'nim' => '2021001',
    'return_date' => now()->addDays(7),
    'loan_status' => 'approved',
    'id_user' => 1 // Admin who approved
]);

// Add books to the loan
LoaningDetail::create([
    'loan_id' => $loan->id,
    'book_id' => 1,
    'amount' => 1
]);
```

### Recording a Return
```php
$return = ReturnModel::create([
    'loan_id' => 1,
    'return_date' => now(),
    'day_late' => 2,
    'charge' => 10000.00,
    'note' => 'Book returned in good condition',
    'id_user' => 1 // Admin who processed return
]);
```

### Querying with Relationships
```php
// Get all books in a category
$category = Category::with('books')->find(1);

// Get all loans for a member
$member = Member::with('loans.loaningDetails.book')->find('2021001');

// Get loan with return information
$loan = Loan::with('return', 'loaningDetails.book')->find(1);
```

---

## Notes

- All tables use Laravel's default timestamp columns (`created_at`, `updated_at`)
- Books and Members tables support soft deletes for data retention
- Foreign keys use CASCADE or SET NULL appropriately
- Indexes are added on foreign keys for query performance
- The system uses Spatie Permission package for role-based access control
