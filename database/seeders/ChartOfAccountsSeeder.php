<?php

namespace Database\Seeders;

use App\Models\Account;
use Illuminate\Database\Seeder;

class ChartOfAccountsSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            ['code' => '1010', 'name' => 'Cash on Hand & in Bank', 'account_type' => 'asset', 'normal_balance' => 'debit'],
            ['code' => '1200', 'name' => 'Accounts Receivable', 'account_type' => 'asset', 'normal_balance' => 'debit'],
            ['code' => '1500', 'name' => 'Office & IT Equipment', 'account_type' => 'asset', 'normal_balance' => 'debit'],
            ['code' => '2010', 'name' => 'Accounts Payable', 'account_type' => 'liability', 'normal_balance' => 'credit'],
            ['code' => '2100', 'name' => 'Notes & Loans Payable', 'account_type' => 'liability', 'normal_balance' => 'credit'],
            ['code' => '3010', 'name' => 'Owner Capital', 'account_type' => 'equity', 'normal_balance' => 'credit'],
            ['code' => '4010', 'name' => 'Service & Sales Revenue', 'account_type' => 'revenue', 'normal_balance' => 'credit'],
            ['code' => '5010', 'name' => 'Supplies Expense', 'account_type' => 'expense', 'normal_balance' => 'debit'],
            ['code' => '5020', 'name' => 'Rent & Utilities Expense', 'account_type' => 'expense', 'normal_balance' => 'debit'],
            ['code' => '5030', 'name' => 'Salaries & Wages Expense', 'account_type' => 'expense', 'normal_balance' => 'debit'],
        ];

        foreach ($accounts as $account) {
            Account::updateOrCreate(['code' => $account['code']], $account);
        }
    }
}