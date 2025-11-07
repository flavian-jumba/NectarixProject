<?php

namespace App\Services;

use App\Enums\Accounting\JournalEntryType;
use App\Enums\Accounting\TransactionType;
use App\Models\Accounting\JournalEntry;
use App\Models\Accounting\Transaction;
use Illuminate\Support\Facades\DB;

class TransactionService
{
    /**
     * Create journal entries for a transaction.
     */
    public function createJournalEntries(Transaction $transaction): void
    {
        if ($transaction->type === TransactionType::Journal) {
            // Journal entries are already created separately for journal transactions
            return;
        }

        // For regular transactions, create corresponding journal entries
        $this->syncJournalEntries($transaction);
    }

    /**
     * Update journal entries for a transaction.
     */
    public function updateJournalEntries(Transaction $transaction): void
    {
        // Delete existing journal entries and recreate them
        $this->deleteJournalEntries($transaction);
        $this->createJournalEntries($transaction);
    }

    /**
     * Delete journal entries for a transaction.
     */
    public function deleteJournalEntries(Transaction $transaction): void
    {
        JournalEntry::where('transaction_id', $transaction->id)->delete();
    }

    /**
     * Sync journal entries for a transaction.
     */
    protected function syncJournalEntries(Transaction $transaction): void
    {
        DB::transaction(function () use ($transaction) {
            // Debit/Credit logic based on transaction type
            if ($transaction->type === TransactionType::Deposit) {
                // Debit: Bank Account, Credit: Account (or Uncategorized)
                $this->createJournalEntry($transaction, $transaction->bank_account->account, JournalEntryType::Debit);
                
                if ($transaction->account_id) {
                    $this->createJournalEntry($transaction, $transaction->account, JournalEntryType::Credit);
                }
            } elseif ($transaction->type === TransactionType::Withdrawal) {
                // Debit: Account (or Uncategorized), Credit: Bank Account
                if ($transaction->account_id) {
                    $this->createJournalEntry($transaction, $transaction->account, JournalEntryType::Debit);
                }
                
                $this->createJournalEntry($transaction, $transaction->bank_account->account, JournalEntryType::Credit);
            } elseif ($transaction->type === TransactionType::Transfer) {
                // Transfer between bank accounts - handle separately if needed
                // Debit: Destination Bank Account, Credit: Source Bank Account
                $this->createJournalEntry($transaction, $transaction->bank_account->account, JournalEntryType::Credit);
            }
        });
    }

    /**
     * Create a single journal entry.
     */
    protected function createJournalEntry(
        Transaction $transaction,
        $account,
        JournalEntryType $type
    ): void {
        JournalEntry::create([
            'company_id' => $transaction->company_id,
            'transaction_id' => $transaction->id,
            'account_id' => $account->id,
            'type' => $type,
            'amount' => $transaction->amount,
            'description' => $transaction->description,
            'created_by' => $transaction->created_by,
            'updated_by' => $transaction->updated_by,
        ]);
    }
}
