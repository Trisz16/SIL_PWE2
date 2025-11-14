<?php

use Livewire\Volt\Component;
use App\Models\Loan;
use App\Models\Member;
use App\Models\Book;
use App\Models\LoaningDetail;

new class extends Component {
    public $selectedBooks = [];
    public $bookQuantities = [];
    public $member = null;

    public function mount()
    {
        if (!auth()->user()->hasRole('Student')) {
            abort(403, 'Unauthorized');
        }

        $this->member = Member::where('nim', auth()->user()->nim)->first();
        
        if (!$this->member) {
            session()->flash('error', 'Member profile not found. Please contact the library administrator.');
            return redirect()->route('student.dashboard');
        }
    }

    public function addBook($bookId)
    {
        if (!in_array($bookId, $this->selectedBooks)) {
            $this->selectedBooks[] = $bookId;
            $this->bookQuantities[$bookId] = 1;
        }
    }

    public function removeBook($bookId)
    {
        $this->selectedBooks = array_values(array_diff($this->selectedBooks, [$bookId]));
        unset($this->bookQuantities[$bookId]);
    }

    public function rules()
    {
        return [
            'selectedBooks' => 'required|array|min:1|max:3',
            'bookQuantities.*' => 'required|integer|min:1',
        ];
    }

    public function save()
    {
        $this->validate();

        // Create loan request (pending status)
        $loan = Loan::create([
            'date_loan' => now(),
            'nim' => $this->member->nim,
            'return_date' => now()->addDays(7),
            'loan_status' => 'pending',
            'id_user' => auth()->id(),
        ]);

        // Add books to loan
        foreach ($this->selectedBooks as $bookId) {
            $book = Book::find($bookId);
            $quantity = $this->bookQuantities[$bookId] ?? 1;
            
            // Check stock
            if ($book->stock < $quantity) {
                $loan->delete();
                session()->flash('error', "Insufficient stock for book: {$book->title}");
                return;
            }
            
            LoaningDetail::create([
                'loan_id' => $loan->id,
                'book_id' => $bookId,
                'amount' => $quantity,
            ]);
            
            // Decrease stock
            $book->decrement('stock', $quantity);
        }

        session()->flash('success', 'Loan request submitted successfully! Please wait for admin approval.');
        
        return redirect()->route('student.loans.show', $loan);
    }

    public function with(): array
    {
        return [
            'books' => Book::where('stock', '>', 0)->with('category')->orderBy('title')->get(),
            'selectedBooksData' => Book::whereIn('id', $this->selectedBooks)->get(),
        ];
    }
}; ?>

<div title="__('Request Loan')">
    <div class="flex h-full w-full flex-1 flex-col gap-6">
        <!-- Page Header -->
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-semibold text-zinc-900 dark:text-white">{{ __('Request Loan') }}</h1>
                <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ __('Select books you want to borrow') }}</p>
            </div>
            <flux:button :href="route('student.loans.index')" wire:navigate variant="ghost" icon="arrow-left">
                {{ __('Back to My Loans') }}
            </flux:button>
        </div>

        @if (session('error'))
            <div class="rounded-xl border border-red-200 bg-red-50 p-4 dark:border-red-900/50 dark:bg-red-900/10">
                <p class="text-sm text-red-800 dark:text-red-400">{{ session('error') }}</p>
            </div>
        @endif

        <div class="grid gap-6 lg:grid-cols-3">
            <!-- Form -->
            <div class="lg:col-span-2 space-y-6">
                <form wire:submit="save" class="space-y-6">
                    <!-- Member Info -->
                    <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                        <h3 class="text-lg font-semibold text-zinc-900 dark:text-white">{{ __('Your Information') }}</h3>
                        <div class="mt-4 grid gap-4 md:grid-cols-2">
                            <div>
                                <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Name') }}</p>
                                <p class="mt-1 text-zinc-900 dark:text-white">{{ $member->name }}</p>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('NIM') }}</p>
                                <p class="mt-1 text-zinc-900 dark:text-white">{{ $member->nim }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Book Selection -->
                    <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                        <h3 class="text-lg font-semibold text-zinc-900 dark:text-white">{{ __('Select Books') }}</h3>
                        <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ __('You can select up to 3 books') }}</p>
                        
                        <div class="mt-4 max-h-96 space-y-2 overflow-y-auto">
                            @foreach($books as $book)
                                <div class="flex items-center justify-between rounded-lg border border-zinc-200 p-3 dark:border-zinc-700">
                                    <div class="flex-1">
                                        <p class="font-medium text-zinc-900 dark:text-white">{{ $book->title }}</p>
                                        <p class="text-sm text-zinc-600 dark:text-zinc-400">
                                            {{ $book->writer }} • {{ $book->category->name }}
                                        </p>
                                        <p class="text-xs text-zinc-500 dark:text-zinc-500">
                                            {{ $book->stock }} {{ __('available') }}
                                            @if($book->location)
                                                • {{ $book->location }}
                                            @endif
                                        </p>
                                    </div>
                                    @if(in_array($book->id, $this->selectedBooks))
                                        <flux:button wire:click="removeBook({{ $book->id }})" size="sm" variant="danger" icon="x-mark">
                                            {{ __('Remove') }}
                                        </flux:button>
                                    @else
                                        <flux:button 
                                            wire:click="addBook({{ $book->id }})" 
                                            size="sm" 
                                            variant="primary" 
                                            icon="plus"
                                            :disabled="count($this->selectedBooks) >= 3"
                                        >
                                            {{ __('Add') }}
                                        </flux:button>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                        @error('selectedBooks')
                            <flux:error>{{ $message }}</flux:error>
                        @enderror>
                    </div>

                    <!-- Form Actions -->
                    <div class="flex items-center justify-end gap-3 rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                        <flux:button :href="route('student.loans.index')" wire:navigate variant="ghost">
                            {{ __('Cancel') }}
                        </flux:button>
                        <flux:button type="submit" variant="primary" icon="check" :disabled="count($this->selectedBooks) === 0">
                            {{ __('Submit Request') }}
                        </flux:button>
                    </div>
                </form>
            </div>

            <!-- Selected Books Sidebar -->
            <div class="space-y-6">
                <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                    <h3 class="text-lg font-semibold text-zinc-900 dark:text-white">{{ __('Selected Books') }}</h3>
                    
                    @if(count($this->selectedBooks) > 0)
                        <div class="mt-4 space-y-3">
                            @foreach($selectedBooksData as $book)
                                <div class="rounded-lg border border-zinc-200 p-3 dark:border-zinc-700">
                                    <p class="font-medium text-zinc-900 dark:text-white">{{ $book->title }}</p>
                                    <p class="text-sm text-zinc-600 dark:text-zinc-400">{{ $book->writer }}</p>
                                    <div class="mt-2">
                                        <flux:label for="qty_{{ $book->id }}">{{ __('Quantity') }}</flux:label>
                                        <flux:input wire:model="bookQuantities.{{ $book->id }}" id="qty_{{ $book->id }}" type="number" min="1" :max="$book->stock" />
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        <div class="mt-4 rounded-lg bg-blue-50 p-3 dark:bg-blue-900/10">
                            <p class="text-sm font-medium text-blue-900 dark:text-blue-300">
                                {{ __('Total Books') }}: {{ count($this->selectedBooks) }} / 3
                            </p>
                        </div>
                    @else
                        <p class="mt-4 text-center text-sm text-zinc-600 dark:text-zinc-400">{{ __('No books selected') }}</p>
                    @endif
                </div>

                <!-- Loan Info -->
                <div class="rounded-xl border border-blue-200 bg-blue-50 p-4 dark:border-blue-900/50 dark:bg-blue-900/10">
                    <div class="flex gap-3">
                        <flux:icon.information-circle class="size-5 text-blue-600 dark:text-blue-400" />
                        <div class="flex-1">
                            <p class="text-sm font-medium text-blue-900 dark:text-blue-300">{{ __('Loan Information') }}</p>
                            <ul class="mt-2 list-inside list-disc space-y-1 text-sm text-blue-800 dark:text-blue-400">
                                <li>{{ __('Maximum 3 books per loan') }}</li>
                                <li>{{ __('Loan period: 7 days') }}</li>
                                <li>{{ __('Late fee: Rp 1,000/day') }}</li>
                                <li>{{ __('Request requires admin approval') }}</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- Quick Links -->
                <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                    <h3 class="mb-4 text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Browse More') }}</h3>
                    <div class="space-y-2">
                        <flux:button :href="route('student.books.index')" wire:navigate class="w-full" variant="ghost" icon="book-open">
                            {{ __('All Books') }}
                        </flux:button>
                        <flux:button :href="route('student.categories.index')" wire:navigate class="w-full" variant="ghost" icon="folder">
                            {{ __('Categories') }}
                        </flux:button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
