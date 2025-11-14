<?php

use Livewire\Volt\Component;
use App\Models\ReturnModel;
use App\Models\Loan;

new class extends Component {
    public $loan_id = '';
    public $return_date = '';
    public $day_late = 0;
    public $charge = 0;
    public $note = '';
    public $late_fee_per_day = 1000; // Rp 1,000 per day

    public function mount()
    {
        if (!auth()->user()->hasRole('Admin')) {
            abort(403, 'Unauthorized');
        }
        
        $this->return_date = date('Y-m-d');
    }

    public function updatedLoanId()
    {
        $this->calculateLateFee();
    }

    public function updatedReturnDate()
    {
        $this->calculateLateFee();
    }

    public function calculateLateFee()
    {
        if ($this->loan_id && $this->return_date) {
            $loan = Loan::find($this->loan_id);
            if ($loan && $loan->return_date) {
                $returnDate = \Carbon\Carbon::parse($this->return_date);
                $dueDate = $loan->return_date;
                
                $this->day_late = max(0, $returnDate->diffInDays($dueDate, false) * -1);
                $this->charge = $this->day_late * $this->late_fee_per_day;
            }
        }
    }

    public function rules()
    {
        return [
            'loan_id' => 'required|exists:loans,id',
            'return_date' => 'required|date',
            'day_late' => 'required|integer|min:0',
            'charge' => 'required|numeric|min:0',
            'note' => 'nullable|string',
        ];
    }

    public function save()
    {
        $validated = $this->validate();

        $loan = Loan::findOrFail($validated['loan_id']);

        // Create return record
        $return = ReturnModel::create([
            'loan_id' => $validated['loan_id'],
            'return_date' => $validated['return_date'],
            'day_late' => $validated['day_late'],
            'charge' => $validated['charge'],
            'note' => $validated['note'],
            'id_user' => auth()->id(),
        ]);

        // Update loan status
        $loan->update(['loan_status' => 'returned']);

        // Return books to stock
        foreach ($loan->loaningDetails as $detail) {
            $detail->book->increment('stock', $detail->amount);
        }

        session()->flash('success', 'Return processed successfully!');
        
        return redirect()->route('admin.returns.show', $return);
    }

    public function with(): array
    {
        return [
            'activeLoans' => Loan::where('loan_status', 'approved')
                ->with(['member', 'loaningDetails.book'])
                ->get(),
            'selectedLoan' => $this->loan_id ? Loan::with(['member', 'loaningDetails.book'])->find($this->loan_id) : null,
        ];
    }
}; ?>

<div title="__('Process Return')">
    <div class="flex h-full w-full flex-1 flex-col gap-6">
        <!-- Page Header -->
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-semibold text-zinc-900 dark:text-white">{{ __('Process Return') }}</h1>
                <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ __('Process a book return') }}</p>
            </div>
            <flux:button :href="route('admin.returns.index')" wire:navigate variant="ghost" icon="arrow-left">
                {{ __('Back to Returns') }}
            </flux:button>
        </div>

        <div class="grid gap-6 lg:grid-cols-3">
            <!-- Form -->
            <div class="lg:col-span-2 space-y-6">
                <form wire:submit="save" class="space-y-6">
                    <!-- Loan Selection -->
                    <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                        <h3 class="text-lg font-semibold text-zinc-900 dark:text-white">{{ __('Select Loan') }}</h3>
                        
                        <div class="mt-4">
                            <flux:label for="loan_id">{{ __('Active Loan') }} <span class="text-red-500">*</span></flux:label>
                            <flux:select wire:model.live="loan_id" id="loan_id">
                                <option value="">{{ __('Choose a loan to return') }}</option>
                                @foreach($activeLoans as $loan)
                                    <option value="{{ $loan->id }}">
                                        #{{ $loan->id }} - {{ $loan->member->name }} ({{ $loan->member->nim }}) - 
                                        {{ $loan->loaningDetails->count() }} {{ __('books') }} - 
                                        Due: {{ $loan->return_date->format('M d, Y') }}
                                    </option>
                                @endforeach
                            </flux:select>
                            @error('loan_id')
                                <flux:error>{{ $message }}</flux:error>
                            @enderror>
                        </div>
                    </div>

                    @if($selectedLoan)
                        <!-- Loan Details -->
                        <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                            <h3 class="text-lg font-semibold text-zinc-900 dark:text-white">{{ __('Loan Details') }}</h3>
                            
                            <div class="mt-4 space-y-3">
                                <div class="grid gap-4 md:grid-cols-2">
                                    <div>
                                        <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Member') }}</p>
                                        <p class="mt-1 text-zinc-900 dark:text-white">{{ $selectedLoan->member->name }}</p>
                                    </div>
                                    <div>
                                        <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('NIM') }}</p>
                                        <p class="mt-1 text-zinc-900 dark:text-white">{{ $selectedLoan->member->nim }}</p>
                                    </div>
                                </div>
                                <div class="grid gap-4 md:grid-cols-2">
                                    <div>
                                        <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Loan Date') }}</p>
                                        <p class="mt-1 text-zinc-900 dark:text-white">{{ $selectedLoan->date_loan->format('M d, Y') }}</p>
                                    </div>
                                    <div>
                                        <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Due Date') }}</p>
                                        <p class="mt-1 text-zinc-900 dark:text-white">{{ $selectedLoan->return_date->format('M d, Y') }}</p>
                                    </div>
                                </div>
                                
                                <div class="border-t border-zinc-200 pt-3 dark:border-zinc-700">
                                    <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Borrowed Books') }}</p>
                                    <div class="mt-2 space-y-2">
                                        @foreach($selectedLoan->loaningDetails as $detail)
                                            <div class="flex items-center justify-between rounded-lg border border-zinc-200 p-2 dark:border-zinc-700">
                                                <span class="text-sm text-zinc-900 dark:text-white">{{ $detail->book->title }}</span>
                                                <span class="text-sm font-medium text-zinc-600 dark:text-zinc-400">x{{ $detail->amount }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Return Information -->
                        <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                            <h3 class="text-lg font-semibold text-zinc-900 dark:text-white">{{ __('Return Information') }}</h3>
                            
                            <div class="mt-4 space-y-4">
                                <div>
                                    <flux:label for="return_date">{{ __('Return Date') }} <span class="text-red-500">*</span></flux:label>
                                    <flux:input wire:model.live="return_date" id="return_date" type="date" />
                                    @error('return_date')
                                        <flux:error>{{ $message }}</flux:error>
                                    @enderror>
                                </div>

                                <div class="grid gap-4 md:grid-cols-2">
                                    <div>
                                        <flux:label for="day_late">{{ __('Days Late') }}</flux:label>
                                        <flux:input wire:model="day_late" id="day_late" type="number" min="0" readonly />
                                        @error('day_late')
                                            <flux:error>{{ $message }}</flux:error>
                                        @enderror>
                                    </div>

                                    <div>
                                        <flux:label for="charge">{{ __('Late Fee (Rp)') }}</flux:label>
                                        <flux:input wire:model="charge" id="charge" type="number" min="0" step="1000" />
                                        @error('charge')
                                            <flux:error>{{ $message }}</flux:error>
                                        @enderror>
                                        <flux:description>{{ __('Rp 1,000 per day late') }}</flux:description>
                                    </div>
                                </div>

                                <div>
                                    <flux:label for="note">{{ __('Notes') }}</flux:label>
                                    <flux:textarea wire:model="note" id="note" rows="3" placeholder="Any notes about the return (optional)" />
                                    @error('note')
                                        <flux:error>{{ $message }}</flux:error>
                                    @enderror>
                                </div>
                            </div>
                        </div>

                        <!-- Form Actions -->
                        <div class="flex items-center justify-end gap-3 rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                            <flux:button :href="route('admin.returns.index')" wire:navigate variant="ghost">
                                {{ __('Cancel') }}
                            </flux:button>
                            <flux:button type="submit" variant="primary" icon="check">
                                {{ __('Process Return') }}
                            </flux:button>
                        </div>
                    @endif
                </form>
            </div>

            <!-- Summary Sidebar -->
            <div class="space-y-6">
                @if($selectedLoan)
                    <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                        <h3 class="text-lg font-semibold text-zinc-900 dark:text-white">{{ __('Return Summary') }}</h3>
                        
                        <div class="mt-4 space-y-3">
                            <div class="flex items-center justify-between">
                                <span class="text-sm text-zinc-600 dark:text-zinc-400">{{ __('Total Books') }}</span>
                                <span class="font-semibold text-zinc-900 dark:text-white">{{ $selectedLoan->loaningDetails->count() }}</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-sm text-zinc-600 dark:text-zinc-400">{{ __('Days Late') }}</span>
                                <span class="font-semibold text-zinc-900 dark:text-white">{{ $day_late }}</span>
                            </div>
                            <div class="flex items-center justify-between border-t border-zinc-200 pt-3 dark:border-zinc-700">
                                <span class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Late Fee') }}</span>
                                <span class="text-lg font-bold text-red-600 dark:text-red-400">Rp {{ number_format($charge, 0, ',', '.') }}</span>
                            </div>
                        </div>
                    </div>

                    @if($day_late > 0)
                        <div class="rounded-xl border border-red-200 bg-red-50 p-4 dark:border-red-900/50 dark:bg-red-900/10">
                            <div class="flex gap-3">
                                <flux:icon.exclamation-triangle class="size-5 text-red-600 dark:text-red-400" />
                                <div class="flex-1">
                                    <p class="text-sm font-medium text-red-900 dark:text-red-300">{{ __('Late Return') }}</p>
                                    <p class="mt-1 text-sm text-red-800 dark:text-red-400">
                                        {{ __('This book is') }} {{ $day_late }} {{ __('days late. A late fee of Rp') }} {{ number_format($charge, 0, ',', '.') }} {{ __('will be charged.') }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="rounded-xl border border-green-200 bg-green-50 p-4 dark:border-green-900/50 dark:bg-green-900/10">
                            <div class="flex gap-3">
                                <flux:icon.check-circle class="size-5 text-green-600 dark:text-green-400" />
                                <div class="flex-1">
                                    <p class="text-sm font-medium text-green-900 dark:text-green-300">{{ __('On Time Return') }}</p>
                                    <p class="mt-1 text-sm text-green-800 dark:text-green-400">
                                        {{ __('No late fees will be charged.') }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    @endif
                @else
                    <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                        <p class="text-center text-sm text-zinc-600 dark:text-zinc-400">{{ __('Select a loan to process return') }}</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
