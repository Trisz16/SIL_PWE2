<?php

use Livewire\Volt\Component;
use Livewire\WithPagination;
use App\Models\Loan;
use App\Models\ReturnModel;
use App\Models\Book;
use App\Models\Member;

new class extends Component {
    use WithPagination;

    public $startDate = '';
    public $endDate = '';
    public $statusFilter = '';
    public $memberFilter = '';
    public $bookFilter = '';
    public $reportType = 'all'; // all, loans, returns

    public function mount()
    {
        if (!auth()->user()->hasRole('Staff')) {
            abort(403, 'Unauthorized');
        }
        
        // Set default date range (last 30 days)
        $this->startDate = now()->subDays(30)->format('Y-m-d');
        $this->endDate = now()->format('Y-m-d');
    }

    public function updatingStartDate()
    {
        $this->resetPage();
    }

    public function updatingEndDate()
    {
        $this->resetPage();
    }

    public function updatingStatusFilter()
    {
        $this->resetPage();
    }

    public function updatingMemberFilter()
    {
        $this->resetPage();
    }

    public function updatingBookFilter()
    {
        $this->resetPage();
    }

    public function updatingReportType()
    {
        $this->resetPage();
    }

    public function exportReport()
    {
        session()->flash('info', 'Export functionality coming soon!');
    }

    public function with(): array
    {
        // Get loans data
        $loansQuery = Loan::with(['member', 'loaningDetails.book', 'confirmedBy', 'return'])
            ->when($this->startDate, function ($query) {
                $query->whereDate('date_loan', '>=', $this->startDate);
            })
            ->when($this->endDate, function ($query) {
                $query->whereDate('date_loan', '<=', $this->endDate);
            })
            ->when($this->statusFilter, function ($query) {
                $query->where('loan_status', $this->statusFilter);
            })
            ->when($this->memberFilter, function ($query) {
                $query->where('nim', $this->memberFilter);
            })
            ->when($this->bookFilter, function ($query) {
                $query->whereHas('loaningDetails', function ($q) {
                    $q->where('book_id', $this->bookFilter);
                });
            });

        // Get returns data
        $returnsQuery = ReturnModel::with(['loan.member', 'loan.loaningDetails.book', 'confirmedBy'])
            ->when($this->startDate, function ($query) {
                $query->whereDate('return_date', '>=', $this->startDate);
            })
            ->when($this->endDate, function ($query) {
                $query->whereDate('return_date', '<=', $this->endDate);
            })
            ->when($this->memberFilter, function ($query) {
                $query->whereHas('loan', function ($q) {
                    $q->where('nim', $this->memberFilter);
                });
            })
            ->when($this->bookFilter, function ($query) {
                $query->whereHas('loan.loaningDetails', function ($q) {
                    $q->where('book_id', $this->bookFilter);
                });
            });

        // Statistics
        $totalLoans = Loan::when($this->startDate, function ($query) {
            $query->whereDate('date_loan', '>=', $this->startDate);
        })->when($this->endDate, function ($query) {
            $query->whereDate('date_loan', '<=', $this->endDate);
        })->count();

        $activeLoans = Loan::where('loan_status', 'approved')
            ->whereDoesntHave('return')
            ->when($this->startDate, function ($query) {
                $query->whereDate('date_loan', '>=', $this->startDate);
            })->when($this->endDate, function ($query) {
                $query->whereDate('date_loan', '<=', $this->endDate);
            })->count();

        $overdueLoans = Loan::where('loan_status', 'overdue')
            ->when($this->startDate, function ($query) {
                $query->whereDate('date_loan', '>=', $this->startDate);
            })->when($this->endDate, function ($query) {
                $query->whereDate('date_loan', '<=', $this->endDate);
            })->count();

        $totalReturns = ReturnModel::when($this->startDate, function ($query) {
            $query->whereDate('return_date', '>=', $this->startDate);
        })->when($this->endDate, function ($query) {
            $query->whereDate('return_date', '<=', $this->endDate);
        })->count();

        $lateReturns = ReturnModel::where('day_late', '>', 0)
            ->when($this->startDate, function ($query) {
                $query->whereDate('return_date', '>=', $this->startDate);
            })->when($this->endDate, function ($query) {
                $query->whereDate('return_date', '<=', $this->endDate);
            })->count();

        $totalLateFees = ReturnModel::when($this->startDate, function ($query) {
            $query->whereDate('return_date', '>=', $this->startDate);
        })->when($this->endDate, function ($query) {
            $query->whereDate('return_date', '<=', $this->endDate);
        })->sum('charge');

        // Get data based on report type
        $data = collect();
        if ($this->reportType === 'all' || $this->reportType === 'loans') {
            $loans = $loansQuery->latest('date_loan')->get();
            $data = $data->concat($loans);
        }
        if ($this->reportType === 'all' || $this->reportType === 'returns') {
            $returns = $returnsQuery->latest('return_date')->get();
            $data = $data->concat($returns);
        }

        // Sort combined data
        $data = $data->sortByDesc(function ($item) {
            return $item instanceof Loan ? $item->date_loan : $item->return_date;
        });

        return [
            'reportData' => $data,
            'totalLoans' => $totalLoans,
            'activeLoans' => $activeLoans,
            'overdueLoans' => $overdueLoans,
            'totalReturns' => $totalReturns,
            'lateReturns' => $lateReturns,
            'totalLateFees' => $totalLateFees,
            'members' => Member::orderBy('name')->get(),
            'books' => Book::orderBy('title')->get(),
        ];
    }
}; ?>

<div title="__('Loaning Reports')">
    <div class="flex h-full w-full flex-1 flex-col gap-6">
        <!-- Page Header -->
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-semibold text-zinc-900 dark:text-white">{{ __('Loaning Reports') }}</h1>
                <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ __('Comprehensive reports of all loans and returns') }}</p>
            </div>
            <flux:button wire:click="exportReport" icon="arrow-down-tray" variant="primary">
                {{ __('Export Report') }}
            </flux:button>
        </div>

        <!-- Statistics Cards -->
        <div class="grid gap-4 md:grid-cols-3 lg:grid-cols-6">
            <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">
                <div class="flex flex-col">
                    <p class="text-xs font-medium text-zinc-600 dark:text-zinc-400">{{ __('Total Loans') }}</p>
                    <p class="mt-1 text-2xl font-bold text-zinc-900 dark:text-white">{{ $totalLoans }}</p>
                </div>
            </div>

            <div class="rounded-xl border border-blue-200 bg-blue-50 p-4 dark:border-blue-900/50 dark:bg-blue-900/10">
                <div class="flex flex-col">
                    <p class="text-xs font-medium text-blue-800 dark:text-blue-400">{{ __('Active') }}</p>
                    <p class="mt-1 text-2xl font-bold text-blue-900 dark:text-blue-300">{{ $activeLoans }}</p>
                </div>
            </div>

            <div class="rounded-xl border border-red-200 bg-red-50 p-4 dark:border-red-900/50 dark:bg-red-900/10">
                <div class="flex flex-col">
                    <p class="text-xs font-medium text-red-800 dark:text-red-400">{{ __('Overdue') }}</p>
                    <p class="mt-1 text-2xl font-bold text-red-900 dark:text-red-300">{{ $overdueLoans }}</p>
                </div>
            </div>

            <div class="rounded-xl border border-green-200 bg-green-50 p-4 dark:border-green-900/50 dark:bg-green-900/10">
                <div class="flex flex-col">
                    <p class="text-xs font-medium text-green-800 dark:text-green-400">{{ __('Returns') }}</p>
                    <p class="mt-1 text-2xl font-bold text-green-900 dark:text-green-300">{{ $totalReturns }}</p>
                </div>
            </div>

            <div class="rounded-xl border border-orange-200 bg-orange-50 p-4 dark:border-orange-900/50 dark:bg-orange-900/10">
                <div class="flex flex-col">
                    <p class="text-xs font-medium text-orange-800 dark:text-orange-400">{{ __('Late Returns') }}</p>
                    <p class="mt-1 text-2xl font-bold text-orange-900 dark:text-orange-300">{{ $lateReturns }}</p>
                </div>
            </div>

            <div class="rounded-xl border border-yellow-200 bg-yellow-50 p-4 dark:border-yellow-900/50 dark:bg-yellow-900/10">
                <div class="flex flex-col">
                    <p class="text-xs font-medium text-yellow-800 dark:text-yellow-400">{{ __('Late Fees') }}</p>
                    <p class="mt-1 text-xl font-bold text-yellow-900 dark:text-yellow-300">Rp {{ number_format($totalLateFees, 0, ',', '.') }}</p>
                </div>
            </div>
        </div>

        @if (session('info'))
            <div class="rounded-xl border border-blue-200 bg-blue-50 p-4 dark:border-blue-900/50 dark:bg-blue-900/10">
                <p class="text-sm text-blue-800 dark:text-blue-400">{{ session('info') }}</p>
            </div>
        @endif

        <!-- Filters -->
        <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">
            <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                <div>
                    <flux:label>{{ __('Report Type') }}</flux:label>
                    <flux:select wire:model.live="reportType">
                        <option value="all">{{ __('All (Loans & Returns)') }}</option>
                        <option value="loans">{{ __('Loans Only') }}</option>
                        <option value="returns">{{ __('Returns Only') }}</option>
                    </flux:select>
                </div>

                <div>
                    <flux:label>{{ __('Start Date') }}</flux:label>
                    <flux:input type="date" wire:model.live="startDate" />
                </div>

                <div>
                    <flux:label>{{ __('End Date') }}</flux:label>
                    <flux:input type="date" wire:model.live="endDate" />
                </div>

                @if($reportType === 'all' || $reportType === 'loans')
                    <div>
                        <flux:label>{{ __('Loan Status') }}</flux:label>
                        <flux:select wire:model.live="statusFilter">
                            <option value="">{{ __('All Status') }}</option>
                            <option value="pending">{{ __('Pending') }}</option>
                            <option value="approved">{{ __('Approved') }}</option>
                            <option value="returned">{{ __('Returned') }}</option>
                            <option value="overdue">{{ __('Overdue') }}</option>
                            <option value="rejected">{{ __('Rejected') }}</option>
                        </flux:select>
                    </div>
                @endif

                <div>
                    <flux:label>{{ __('Member') }}</flux:label>
                    <flux:select wire:model.live="memberFilter">
                        <option value="">{{ __('All Members') }}</option>
                        @foreach($members as $member)
                            <option value="{{ $member->nim }}">{{ $member->name }} ({{ $member->nim }})</option>
                        @endforeach
                    </flux:select>
                </div>

                <div>
                    <flux:label>{{ __('Book') }}</flux:label>
                    <flux:select wire:model.live="bookFilter">
                        <option value="">{{ __('All Books') }}</option>
                        @foreach($books as $book)
                            <option value="{{ $book->id }}">{{ $book->title }}</option>
                        @endforeach
                    </flux:select>
                </div>
            </div>
        </div>

        <!-- Report Data -->
        <div class="rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="border-b border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-800">
                        <tr>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-zinc-900 dark:text-white">{{ __('Type') }}</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-zinc-900 dark:text-white">{{ __('ID') }}</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-zinc-900 dark:text-white">{{ __('Member') }}</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-zinc-900 dark:text-white">{{ __('Date') }}</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-zinc-900 dark:text-white">{{ __('Books') }}</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-zinc-900 dark:text-white">{{ __('Status/Info') }}</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-zinc-900 dark:text-white">{{ __('Confirmed By') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                        @forelse($reportData as $item)
                            @if($item instanceof App\Models\Loan)
                                <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800">
                                    <td class="px-4 py-3">
                                        <flux:badge color="blue" size="sm">{{ __('Loan') }}</flux:badge>
                                    </td>
                                    <td class="px-4 py-3 text-sm font-medium text-zinc-900 dark:text-white">#{{ $item->id }}</td>
                                    <td class="px-4 py-3">
                                        <div class="font-medium text-zinc-900 dark:text-white">{{ $item->member->name }}</div>
                                        <div class="text-sm text-zinc-600 dark:text-zinc-400">{{ $item->member->nim }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-sm text-zinc-600 dark:text-zinc-400">
                                        {{ $item->date_loan->format('M d, Y') }}
                                        @if($item->return_date)
                                            <div class="text-xs">{{ __('Due:') }} {{ $item->return_date->format('M d, Y') }}</div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-sm text-zinc-600 dark:text-zinc-400">
                                        {{ $item->loaningDetails->count() }} {{ __('book(s)') }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <flux:badge 
                                            :color="$item->loan_status === 'approved' ? 'green' : 
                                                   ($item->loan_status === 'pending' ? 'yellow' : 
                                                   ($item->loan_status === 'returned' ? 'blue' : 'red'))"
                                        >
                                            {{ ucfirst($item->loan_status) }}
                                        </flux:badge>
                                    </td>
                                    <td class="px-4 py-3 text-sm text-zinc-600 dark:text-zinc-400">
                                        {{ $item->confirmedBy ? $item->confirmedBy->name : '-' }}
                                    </td>
                                </tr>
                            @else
                                <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800">
                                    <td class="px-4 py-3">
                                        <flux:badge color="green" size="sm">{{ __('Return') }}</flux:badge>
                                    </td>
                                    <td class="px-4 py-3 text-sm font-medium text-zinc-900 dark:text-white">#{{ $item->id }}</td>
                                    <td class="px-4 py-3">
                                        <div class="font-medium text-zinc-900 dark:text-white">{{ $item->loan->member->name }}</div>
                                        <div class="text-sm text-zinc-600 dark:text-zinc-400">{{ $item->loan->member->nim }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-sm text-zinc-600 dark:text-zinc-400">
                                        {{ $item->return_date->format('M d, Y') }}
                                    </td>
                                    <td class="px-4 py-3 text-sm text-zinc-600 dark:text-zinc-400">
                                        {{ $item->loan->loaningDetails->count() }} {{ __('book(s)') }}
                                    </td>
                                    <td class="px-4 py-3">
                                        @if($item->day_late > 0)
                                            <div class="text-sm">
                                                <flux:badge color="red" size="sm">{{ $item->day_late }} {{ __('days late') }}</flux:badge>
                                                <div class="mt-1 text-xs text-red-600 dark:text-red-400">
                                                    Rp {{ number_format($item->charge, 0, ',', '.') }}
                                                </div>
                                            </div>
                                        @else
                                            <flux:badge color="green" size="sm">{{ __('On time') }}</flux:badge>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-sm text-zinc-600 dark:text-zinc-400">
                                        {{ $item->confirmedBy ? $item->confirmedBy->name : '-' }}
                                    </td>
                                </tr>
                            @endif
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-8 text-center text-sm text-zinc-600 dark:text-zinc-400">
                                    {{ __('No data found for the selected filters.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
