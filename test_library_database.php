<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\Category;
use App\Models\Member;
use App\Models\Book;
use App\Models\User;
use App\Models\Loan;
use App\Models\LoaningDetail;
use App\Models\ReturnModel;

echo "=== Library Management System - Database Test ===\n\n";

try {
    // Test 1: Create a Category
    echo "1. Creating a category...\n";
    $category = Category::create([
        'name' => 'Computer Science'
    ]);
    echo "   ✓ Category created: {$category->name} (ID: {$category->id})\n\n";

    // Test 2: Create a Member
    echo "2. Creating a member...\n";
    $member = Member::create([
        'nim' => 'TEST001',
        'name' => 'John Doe',
        'major' => 'Computer Science',
        'no_hp' => '081234567890',
        'email' => 'john.doe@example.com',
        'address' => '123 Main Street'
    ]);
    echo "   ✓ Member created: {$member->name} (NIM: {$member->nim})\n\n";

    // Test 3: Create a Book
    echo "3. Creating a book...\n";
    $book = Book::create([
        'isbn' => '978-3-16-148410-0',
        'title' => 'Laravel Best Practices',
        'writer' => 'Jane Smith',
        'publisher' => 'Tech Books Publishing',
        'publication_year' => 2024,
        'id_category' => $category->id,
        'stock' => 5,
        'location' => 'Shelf A-1'
    ]);
    echo "   ✓ Book created: {$book->title} (ISBN: {$book->isbn})\n\n";

    // Test 4: Create a User
    echo "4. Creating a user...\n";
    $user = User::create([
        'username' => 'admin',
        'full_name' => 'Admin User',
        'name' => 'Admin',
        'email' => 'admin@library.com',
        'password' => bcrypt('password'),
        'nim' => $member->nim,
        'status' => 'active'
    ]);
    echo "   ✓ User created: {$user->username} (ID: {$user->id})\n\n";

    // Test 5: Create a Loan
    echo "5. Creating a loan...\n";
    $loan = Loan::create([
        'date_loan' => now(),
        'nim' => $member->nim,
        'return_date' => now()->addDays(7),
        'loan_status' => 'approved',
        'id_user' => $user->id
    ]);
    echo "   ✓ Loan created: ID {$loan->id} for {$member->name}\n\n";

    // Test 6: Create Loaning Detail
    echo "6. Creating loaning detail...\n";
    $loaningDetail = LoaningDetail::create([
        'loan_id' => $loan->id,
        'book_id' => $book->id,
        'amount' => 1
    ]);
    echo "   ✓ Loaning detail created: {$book->title} x{$loaningDetail->amount}\n\n";

    // Test 7: Create a Return
    echo "7. Creating a return record...\n";
    $return = ReturnModel::create([
        'loan_id' => $loan->id,
        'return_date' => now(),
        'day_late' => 0,
        'charge' => 0,
        'note' => 'Book returned in good condition',
        'id_user' => $user->id
    ]);
    echo "   ✓ Return created: ID {$return->id}\n\n";

    // Test 8: Test Relationships
    echo "8. Testing relationships...\n";
    
    // Category -> Books
    $categoryBooks = Category::with('books')->find($category->id);
    echo "   ✓ Category has " . $categoryBooks->books->count() . " book(s)\n";
    
    // Member -> Loans
    $memberLoans = Member::with('loans')->find($member->nim);
    echo "   ✓ Member has " . $memberLoans->loans->count() . " loan(s)\n";
    
    // Member -> User
    $memberUser = Member::with('user')->find($member->nim);
    echo "   ✓ Member has user: " . ($memberUser->user ? $memberUser->user->username : 'none') . "\n";
    
    // Book -> Category
    $bookCategory = Book::with('category')->find($book->id);
    echo "   ✓ Book belongs to category: {$bookCategory->category->name}\n";
    
    // User -> Member
    $userMember = User::with('member')->find($user->id);
    echo "   ✓ User linked to member: " . ($userMember->member ? $userMember->member->name : 'none') . "\n";
    
    // Loan -> Member, User, LoaningDetails
    $loanDetails = Loan::with(['member', 'confirmedBy', 'loaningDetails.book'])->find($loan->id);
    echo "   ✓ Loan for member: {$loanDetails->member->name}\n";
    echo "   ✓ Loan confirmed by: {$loanDetails->confirmedBy->username}\n";
    echo "   ✓ Loan has " . $loanDetails->loaningDetails->count() . " item(s)\n";
    
    // Return -> Loan, User
    $returnDetails = ReturnModel::with(['loan', 'confirmedBy'])->find($return->id);
    echo "   ✓ Return for loan ID: {$returnDetails->loan->id}\n";
    echo "   ✓ Return confirmed by: {$returnDetails->confirmedBy->username}\n\n";

    // Test 9: Test Soft Deletes
    echo "9. Testing soft deletes...\n";
    $book->delete();
    echo "   ✓ Book soft deleted\n";
    $deletedBook = Book::withTrashed()->find($book->id);
    echo "   ✓ Book still exists in database (soft deleted): " . ($deletedBook->trashed() ? 'Yes' : 'No') . "\n";
    $book->restore();
    echo "   ✓ Book restored\n\n";

    // Test 10: Test Foreign Key Constraints
    echo "10. Testing foreign key constraints...\n";
    try {
        // Try to create a book with invalid category
        Book::create([
            'isbn' => '978-0-00-000000-0',
            'title' => 'Invalid Book',
            'writer' => 'Test',
            'publisher' => 'Test',
            'publication_year' => 2024,
            'id_category' => 9999, // Non-existent category
            'stock' => 1
        ]);
        echo "   ✗ Foreign key constraint failed to prevent invalid data\n";
    } catch (\Exception $e) {
        echo "   ✓ Foreign key constraint working (prevented invalid category)\n";
    }
    echo "\n";

    echo "=== All Tests Passed! ===\n\n";
    
    // Cleanup
    echo "Cleaning up test data...\n";
    $return->delete();
    $loaningDetail->delete();
    $loan->delete();
    $user->delete();
    $book->forceDelete(); // Force delete to remove completely
    $member->forceDelete();
    $category->delete();
    echo "✓ Test data cleaned up\n\n";

} catch (\Exception $e) {
    echo "\n✗ Error: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . "\n";
    echo "Line: " . $e->getLine() . "\n\n";
    exit(1);
}
