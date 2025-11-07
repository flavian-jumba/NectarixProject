<?php

namespace App\Services;

use App\Enums\Accounting\AccountType;
use App\Enums\Accounting\JournalEntryType;
use App\Models\Accounting\Account;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AccountService
{
    /**
     * Get the ending balance for an account within a date range.
     */
    public function getEndingBalance(
        Account $account,
        ?Carbon $startDate = null,
        ?Carbon $endDate = null
    ): int {
        $startDate = $startDate ?? Carbon::parse($account->company->default->fiscalYearStart);
        $endDate = $endDate ?? Carbon::parse($account->company->default->fiscalYearEnd);

        // Get all journal entries for this account within the date range
        $entries = $account->journalEntries()
            ->whereHas('transaction', function ($query) use ($startDate, $endDate) {
                $query->whereBetween('posted_at', [$startDate, $endDate]);
            })
            ->get();

        // Calculate balance based on account type and entry types
        $balance = $this->calculateBalance($account, $entries);

        return $balance;
    }

    /**
     * Calculate balance based on account type and journal entries.
     */
    protected function calculateBalance(Account $account, $entries): int
    {
        $debits = $entries->where('type', JournalEntryType::Debit)->sum('amount');
        $credits = $entries->where('type', JournalEntryType::Credit)->sum('amount');

        // Normal balance calculation based on account type
        if ($this->hasNormalDebitBalance($account->type)) {
            // Assets, Expenses have normal debit balance
            return $debits - $credits;
        }

        // Liabilities, Equity, Revenue have normal credit balance
        return $credits - $debits;
    }

    /**
     * Check if account type has normal debit balance.
     */
    protected function hasNormalDebitBalance(AccountType $type): bool
    {
        return $type->isNormalDebitBalance();
    }

    /**
     * Get the opening balance for an account.
     */
    public function getOpeningBalance(Account $account, Carbon $date): int
    {
        $fiscalYearStart = Carbon::parse($account->company->default->fiscalYearStart);
        
        return $this->getEndingBalance($account, $fiscalYearStart, $date);
    }

    /**
     * Get account balance at a specific date.
     */
    public function getBalanceAtDate(Account $account, Carbon $date): int
    {
        $fiscalYearStart = Carbon::parse($account->company->default->fiscalYearStart);
        
        return $this->getEndingBalance($account, $fiscalYearStart, $date);
    }
}
