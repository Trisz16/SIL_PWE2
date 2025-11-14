<?php

use Livewire\Volt\Component;
use App\Models\Loan;
use App\Models\Member;
use App\Models\Book;
use App\Models\LoaningDetail;

new class extends Component {
    public $nim = '';
    public $date_loan = '';
    public $return_date = '';
    public $selectedBooks = [];
    public $bookQuantities = [];

    public function mount()
    {
        if (!auth()->user()->hasRole('Admin')) {
            abort(403, 'Unauthorized');
        }
        
        $this->date_loan = date('Y-m-d');
        $this->return_date = date('Y-m-d', strtotime('+7 days'));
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
            'nim' => 'required|exists:members,nim',
            'date_loan' => 'required|date',
            'return_date' => 'required|date|after:date_loan',
            'selectedBooks' => 'required|array|min:1',
            'bookQuantities.*' => 'required|integer|min:1',
        ];
    }

    public function save()
    {
        $validated = $this->validate();

        // Create loan
        $loan = Loan::create([
            'date_loan' => $validated['date_loan'],
            'nim' => $validated['nim'],
            'return_date' => $validated['return_date'],
            'loan_status' => 'approved',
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

        session()->flash('success', 'Loan created successfully!');
        
        return redirect()->route('admin.loans.show', $loan);
    }

    public function with(): array
    {
        return [
            'members' => Member::orderBy('name')->get(),
            'books' => Book::where('stock', '>', 0)->with('category')->orderBy('title')->get(),
            'selectedBooksData' => Book::whereIn('id', $this->selectedBooks)->get(),
        ];
    }
}; ?>

<div title="__('Create New Loan')">
    <div class="flex h-full w-full flex-1 flex-col gap-6">
        <!-- Page Header -->
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-semibold text-zinc-900 dark:text-white">{{ __('Create New Loan') }}</h1>
                <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ __('Create a book loan for a member') }}</p>
            </div>
            <flux:button :href="route('admin.loans.index')" wire:navigate variant="ghost" icon="arrow-left">
                {{ __('Back to Loans') }}
            </flux:button>
        </div>

        <div class="grid gap-6 lg:grid-cols-3">
            <!-- Form -->
            <div class="lg:col-span-2 space-y-6">
                <form wire:submit="save" class="space-y-6">
                    <!-- Member Selection -->
                    <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                        <h3 class="text-lg font-semibold text-zinc-900 dark:text-white">{{ __('Member Information') }}</h3>
                        
                        <div class="mt-4">
                            <flux:label for="nim">{{ __('Select Member') }} <span class="text-red-500">*</span></flux:label>
                            <flux:select wire:model="nim" id="nim">
                                <option value="">{{ __('Choose a member') }}</option>
                                @foreach($members as $member)
                                    <option value="{{ $member->nim }}">{{ $member->name }} ({{ $member->nim }})</option>
                                @endforeach
                            </flux:select>
                            @error('nim')
                                <flux:error>{{ $message }}</flux:error>
                            @enderror>
                        </div>
                    </div>

                    <!-- Loan Dates -->
                    <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                        <h3 class="text-lg font-semibold text-zinc-900 dark:text-white">{{ __('Loan Period') }}</h3>
                        
                        <div class="mt-4 grid gap-4 md:grid-cols-2">
                            <div>
                                <flux:label for="date_loan">{{ __('Loan Date') }} <span class="text-red-500">*</span></flux:label>
                                <flux:input wire:model="date_loan" id="date_loan" type="date" />
                                @error('date_loan')
                                    <flux:error>{{ $message }}</flux:error>
                                @enderror>
                            </div>

                            <div>
                                <flux:label for="return_date">{{ __('Return Date') }} <span class="text-red-500">*</span></flux:label>
                                <flux:input wire:model="return_date" id="return_date" type="date" />
                                @error('return_date')
                                    <flux:error>{{ $message }}</flux:error>
                                @enderror>
                            </div>
                        </div>
                    </div>

                    <!-- Book Selection -->
                    <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                        <h3 class="text-lg font-semibold text-zinc-900 dark:text-white">{{ __('Select Books') }}</h3>
                        
                        <div class="mt-4 max-h-96 space-y-2 overflow-y-auto">
                            @foreach($books as $book)
                                <div class="flex items-center justify-between rounded-lg border border-zinc-200 p-3 dark:border-zinc-700">
                                    <div class="flex-1">
                                        <p class="font-medium text-zinc-900 dark:text-white">{{ $book->title }}</p>
                                        <p class="text-sm text-zinc-600 dark:text-zinc-400">
                                            {{ $book->writer }} • {{ $book->category->name }} • 
                                            <span class="font-medium">{{ $book->stock }} available</span>
                                        </p>
                                    </div>
                                    @if(in_array($book->id, $this->selectedBooks))
                                        <flux:button wire:click="removeBook({{ $book->id }})" size="sm" variant="danger" icon="x-mark">
                                            {{ __('Remove') }}
                                        </flux:button>
                                    @else
                                        <flux:button wire:click="addBook({{ $book->id }})" size="sm" variant="primary" icon="plus">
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
                        <flux:button :href="route('admin.loans.index')" wire:navigate variant="ghost">
                            {{ __('Cancel') }}
                        </flux:button>
                        <flux:button type="submit" variant="primary" icon="check">
                            {{ __('Create Loan') }}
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
                                {{ __('Total Books') }}: {{ count($this->selectedBooks) }}
                            </p>
                        </div>
                    @else
                        <p class="mt-4 text-center text-sm text-zinc-600 dark:text-zinc-400">{{ __('No books selected') }}</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
