<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\JournalEntry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AccountingController extends Controller
{
    public function index(): View
    {
        $accounts = Account::where('is_active', true)->orderBy('code')->get();

        // Analytical Aggregations (Posted entries only)
        $summary = Account::leftJoin('journal_entry_lines', 'accounts.id', '=', 'journal_entry_lines.account_id')
            ->leftJoin('journal_entries', function ($join) {
                $join->on('journal_entries.id', '=', 'journal_entry_lines.journal_entry_id')
                     ->where('journal_entries.status', '=', 'posted');
            })
            ->select(
                'accounts.id',
                'accounts.code',
                'accounts.name',
                'accounts.account_type',
                'accounts.normal_balance',
                DB::raw('COALESCE(SUM(CASE WHEN journal_entries.id IS NOT NULL THEN journal_entry_lines.debit ELSE 0 END), 0) as total_debit'),
                DB::raw('COALESCE(SUM(CASE WHEN journal_entries.id IS NOT NULL THEN journal_entry_lines.credit ELSE 0 END), 0) as total_credit')
            )
            ->groupBy('accounts.id', 'accounts.code', 'accounts.name', 'accounts.account_type', 'accounts.normal_balance')
            ->orderBy('accounts.code')
            ->get()
            ->map(function ($row) {
                $row->net_balance = $row->normal_balance === 'debit'
                    ? (float) $row->total_debit - (float) $row->total_credit
                    : (float) $row->total_credit - (float) $row->total_debit;
                return $row;
            });

        $totalAssets      = $summary->where('account_type', 'asset')->sum('net_balance');
        $totalLiabilities = $summary->where('account_type', 'liability')->sum('net_balance');
        $totalEquity      = $summary->where('account_type', 'equity')->sum('net_balance');
        $totalRevenue     = $summary->where('account_type', 'revenue')->sum('net_balance');
        $totalExpenses    = $summary->where('account_type', 'expense')->sum('net_balance');
        $netIncome        = $totalRevenue - $totalExpenses;

        // Trial Balance verification totals
        $trialDebit  = $summary->sum('total_debit');
        $trialCredit = $summary->sum('total_credit');

        $entries = JournalEntry::with('lines.account')
            ->latest('entry_date')
            ->latest('id')
            ->paginate(10);

        return view('accounting.index', compact(
            'accounts',
            'summary',
            'entries',
            'totalAssets',
            'totalLiabilities',
            'totalEquity',
            'totalRevenue',
            'totalExpenses',
            'netIncome',
            'trialDebit',
            'trialCredit'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'entry_date'         => ['required', 'date'],
            'reference_no'       => ['required', 'string', 'max:50', 'unique:journal_entries,reference_no'],
            'description'        => ['required', 'string', 'max:255'],
            'lines'              => ['required', 'array', 'min:2'],
            'lines.*.account_id' => ['required', 'exists:accounts,id'],
            'lines.*.debit'      => ['nullable', 'numeric', 'min:0'],
            'lines.*.credit'     => ['nullable', 'numeric', 'min:0'],
        ]);

        // Filter out completely blank rows and normalize values in cents to avoid float drift
        $cleanLines = [];
        $totalDebitCents = 0;
        $totalCreditCents = 0;

        foreach ($validated['lines'] as $line) {
            $debit  = round((float) ($line['debit'] ?? 0), 2);
            $credit = round((float) ($line['credit'] ?? 0), 2);

            if ($debit == 0.0 && $credit == 0.0) {
                continue;
            }

            if ($debit > 0 && $credit > 0) {
                throw ValidationException::withMessages([
                    'lines' => 'A single journal line cannot contain both a debit and a credit.',
                ]);
            }

            $totalDebitCents  += (int) round($debit * 100);
            $totalCreditCents += (int) round($credit * 100);

            $cleanLines[] = [
                'account_id' => $line['account_id'],
                'debit'      => $debit,
                'credit'     => $credit,
            ];
        }

        if (count($cleanLines) < 2) {
            throw ValidationException::withMessages([
                'lines' => 'A valid double-entry journal requires at least two non-zero lines.',
            ]);
        }

        if ($totalDebitCents !== $totalCreditCents) {
            throw ValidationException::withMessages([
                'lines' => sprintf(
                    'Unbalanced entry: Total Debits (₱%s) must equal Total Credits (₱%s).',
                    number_format($totalDebitCents / 100, 2),
                    number_format($totalCreditCents / 100, 2)
                ),
            ]);
        }

        DB::transaction(function () use ($validated, $cleanLines) {
            $entry = JournalEntry::create([
                'entry_date'   => $validated['entry_date'],
                'reference_no' => $validated['reference_no'],
                'description'  => $validated['description'],
                'status'       => 'posted',
            ]);

            $entry->lines()->createMany($cleanLines);
        });

        return redirect()->route('accounting.index')->with('success', 'Journal entry posted.');
    }

    public function void(JournalEntry $journalEntry): RedirectResponse
    {
        if ($journalEntry->status === 'voided') {
            return back()->with('error', 'Entry is already voided.');
        }

        $journalEntry->update(['status' => 'voided']);

        return redirect()->route('accounting.index')->with('success', "Entry {$journalEntry->reference_no} voided.");
    }
}