<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>General Ledger & Financial Reports</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="bg-slate-50 text-slate-800 antialiased">
<div class="max-w-7xl mx-auto px-4 py-8 space-y-8">

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between border-b border-slate-200 pb-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Accounting Ledger & Reports</h1>
            <p class="text-sm text-slate-500">Double-entry journal system with live Trial Balance, Income Statement, and Balance Sheet.</p>
        </div>
        <div class="mt-2 sm:mt-0 text-xs font-medium px-3 py-1.5 rounded-full {{ round($trialDebit, 2) === round($trialCredit, 2) ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
            Trial Balance: ₱{{ number_format($trialDebit, 2) }} Dr / ₱{{ number_format($trialCredit, 2) }} Cr
        </div>
    </div>

    @if(session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-lg text-sm">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-lg text-sm">
            <ul class="list-disc list-inside space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Financial Statement KPI Cards --}}
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Total Assets</div>
            <div class="mt-2 text-2xl font-bold text-slate-900">₱{{ number_format($totalAssets, 2) }}</div>
        </div>
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Liabilities + Equity (+Net Inc.)</div>
            <div class="mt-2 text-2xl font-bold text-slate-900">₱{{ number_format($totalLiabilities + $totalEquity + $netIncome, 2) }}</div>
            <div class="mt-1 text-xs text-slate-500">Liab: ₱{{ number_format($totalLiabilities, 2) }} | Eq: ₱{{ number_format($totalEquity, 2) }}</div>
        </div>
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Revenue vs Expenses</div>
            <div class="mt-2 text-lg font-bold text-slate-900">₱{{ number_format($totalRevenue, 2) }} <span class="text-slate-400 font-normal">/</span> ₱{{ number_format($totalExpenses, 2) }}</div>
        </div>
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Net Income (P&L)</div>
            <div class="mt-2 text-2xl font-bold {{ $netIncome >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                ₱{{ number_format($netIncome, 2) }}
            </div>
        </div>
    </div>

    {{-- New Journal Entry Form --}}
    <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm"
         x-data="{
            lines: [
                { account_id: '', debit: '', credit: '' },
                { account_id: '', debit: '', credit: '' }
            ],
            addLine() { this.lines.push({ account_id: '', debit: '', credit: '' }); },
            removeLine(i) { if (this.lines.length > 2) this.lines.splice(i, 1); },
            totalDebit() { return this.lines.reduce((sum, l) => sum + (parseFloat(l.debit) || 0), 0); },
            totalCredit() { return this.lines.reduce((sum, l) => sum + (parseFloat(l.credit) || 0), 0); },
            isBalanced() {
                const d = Math.round(this.totalDebit() * 100);
                const c = Math.round(this.totalCredit() * 100);
                return d > 0 && d === c;
            }
         }">
        <h2 class="text-lg font-semibold text-slate-900 mb-4">Record Journal Entry</h2>

        <form method="POST" action="{{ route('accounting.entries.store') }}" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Entry Date</label>
                    <input type="date" name="entry_date" value="{{ old('entry_date', now()->toDateString()) }}" required
                           class="w-full rounded-lg border-slate-300 border px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Reference No.</label>
                    <input type="text" name="reference_no" value="{{ old('reference_no', 'JE-' . now()->format('Ymd-His')) }}" required
                           class="w-full rounded-lg border-slate-300 border px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Description</label>
                    <input type="text" name="description" value="{{ old('description') }}" placeholder="e.g., Client invoice payment" required
                           class="w-full rounded-lg border-slate-300 border px-3 py-2 text-sm">
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm border-collapse">
                    <thead>
                        <tr class="border-b border-slate-200 text-left text-xs uppercase text-slate-500">
                            <th class="py-2 pr-3">Account</th>
                            <th class="py-2 px-3 w-40">Debit (₱)</th>
                            <th class="py-2 px-3 w-40">Credit (₱)</th>
                            <th class="py-2 pl-3 w-16"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-for="(line, index) in lines" :key="index">
                            <tr>
                                <td class="py-2 pr-3">
                                    <select :name="`lines[${index}][account_id]`" x-model="line.account_id" required
                                            class="w-full rounded-lg border-slate-300 border px-3 py-2 text-sm bg-white">
                                        <option value="">Select Account...</option>
                                        @foreach($accounts as $account)
                                            <option value="{{ $account->id }}">
                                                {{ $account->code }} — {{ $account->name }} ({{ ucfirst($account->account_type) }})
                                            </option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="py-2 px-3">
                                    <input type="number" step="0.01" min="0" :name="`lines[${index}][debit]`"
                                           x-model="line.debit" @input="if(parseFloat(line.debit) > 0) line.credit = ''"
                                           placeholder="0.00"
                                           class="w-full rounded-lg border-slate-300 border px-3 py-2 text-sm text-right">
                                </td>
                                <td class="py-2 px-3">
                                    <input type="number" step="0.01" min="0" :name="`lines[${index}][credit]`"
                                           x-model="line.credit" @input="if(parseFloat(line.credit) > 0) line.debit = ''"
                                           placeholder="0.00"
                                           class="w-full rounded-lg border-slate-300 border px-3 py-2 text-sm text-right">
                                </td>
                                <td class="py-2 pl-3 text-right">
                                    <button type="button" @click="removeLine(index)" x-show="lines.length > 2"
                                            class="text-xs text-rose-600 hover:underline">Remove</button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                    <tfoot>
                        <tr class="border-t-2 border-slate-200 font-semibold">
                            <td class="py-3 pr-3">
                                <button type="button" @click="addLine()"
                                        class="text-xs font-medium text-indigo-600 hover:text-indigo-800">+ Add Line</button>
                            </td>
                            <td class="py-3 px-3 text-right" x-text="'₱' + totalDebit().toFixed(2)"></td>
                            <td class="py-3 px-3 text-right" x-text="'₱' + totalCredit().toFixed(2)"></td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div class="flex items-center justify-between pt-2">
                <span class="text-xs font-medium" :class="isBalanced() ? 'text-emerald-600' : 'text-amber-600'"
                      x-text="isBalanced() ? 'Balanced and ready to post' : 'Debits and Credits must match and be greater than 0'"></span>
                <button type="submit" :disabled="!isBalanced()"
                        class="px-5 py-2.5 rounded-lg text-sm font-semibold text-white bg-slate-900 hover:bg-slate-800 disabled:opacity-40 disabled:cursor-not-allowed">
                    Post Journal Entry
                </button>
            </div>
        </form>
    </div>

    {{-- Chart of Accounts & Trial Balance Summary --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200">
            <h2 class="text-lg font-semibold text-slate-900">Trial Balance & Account Summary</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-6 py-3 text-left">Code</th>
                        <th class="px-6 py-3 text-left">Account</th>
                        <th class="px-6 py-3 text-left">Type</th>
                        <th class="px-6 py-3 text-right">Total Debit</th>
                        <th class="px-6 py-3 text-right">Total Credit</th>
                        <th class="px-6 py-3 text-right">Net Balance</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($summary as $row)
                        <tr>
                            <td class="px-6 py-3 font-mono text-xs text-slate-500">{{ $row->code }}</td>
                            <td class="px-6 py-3 font-medium text-slate-900">{{ $row->name }}</td>
                            <td class="px-6 py-3 capitalize text-slate-600">{{ $row->account_type }}</td>
                            <td class="px-6 py-3 text-right">₱{{ number_format($row->total_debit, 2) }}</td>
                            <td class="px-6 py-3 text-right">₱{{ number_format($row->total_credit, 2) }}</td>
                            <td class="px-6 py-3 text-right font-semibold">₱{{ number_format($row->net_balance, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- General Journal Log --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200">
            <h2 class="text-lg font-semibold text-slate-900">General Journal History</h2>
        </div>
        <div class="divide-y divide-slate-200">
            @forelse($entries as $entry)
                <div class="p-6 {{ $entry->status === 'voided' ? 'opacity-50 bg-slate-50' : '' }}">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                        <div>
                            <span class="font-mono text-xs font-semibold text-indigo-600">{{ $entry->reference_no }}</span>
                            <span class="mx-2 text-slate-300">|</span>
                            <span class="text-xs text-slate-500">{{ $entry->entry_date->format('M d, Y') }}</span>
                            <p class="font-medium text-slate-900 mt-0.5">{{ $entry->description }}</p>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="text-xs uppercase px-2.5 py-1 rounded-full font-semibold {{ $entry->status === 'posted' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-700' }}">
                                {{ $entry->status }}
                            </span>
                            @if($entry->status === 'posted')
                                <form method="POST" action="{{ route('accounting.entries.void', $entry) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="text-xs text-rose-600 hover:underline">Void</button>
                                </form>
                            @endif
                        </div>
                    </div>
                    <table class="w-full text-xs text-slate-600">
                        @foreach($entry->lines as $line)
                            <tr class="border-t border-slate-100">
                                <td class="py-1.5 {{ $line->credit > 0 ? 'pl-6' : '' }}">
                                    {{ $line->account->code }} — {{ $line->account->name }}
                                </td>
                                <td class="py-1.5 text-right w-32">{{ $line->debit > 0 ? '₱' . number_format($line->debit, 2) : '' }}</td>
                                <td class="py-1.5 text-right w-32">{{ $line->credit > 0 ? '₱' . number_format($line->credit, 2) : '' }}</td>
                            </tr>
                        @endforeach
                    </table>
                </div>
            @empty
                <div class="p-6 text-sm text-slate-500">No journal entries recorded yet.</div>
            @endforelse
        </div>
        <div class="px-6 py-3 border-t border-slate-200">
            {{ $entries->links() }}
        </div>
    </div>

</div>
</body>
</html>