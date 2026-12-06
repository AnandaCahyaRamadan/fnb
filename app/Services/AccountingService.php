<?php

namespace App\Services;

use App\Models\Account;
use App\Models\FinancialTransaction;
use App\Models\FinancialTransactionItem;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class AccountingService
{
    /**
     * @return array<int, array{code: string, name: string, account_type: string}>
     */
    public static function defaultChartOfAccounts(): array
    {
        return [
            ['code' => '1001', 'name' => 'Kas', 'account_type' => 'asset'],
            ['code' => '1002', 'name' => 'Bank', 'account_type' => 'asset'],
            ['code' => '1101', 'name' => 'Persediaan Bahan Baku', 'account_type' => 'asset'],
            ['code' => '2001', 'name' => 'Utang Usaha', 'account_type' => 'liability'],
            ['code' => '3001', 'name' => 'Modal', 'account_type' => 'equity'],
            ['code' => '4001', 'name' => 'Pendapatan Penjualan', 'account_type' => 'revenue'],
            ['code' => '5001', 'name' => 'Harga Pokok Penjualan', 'account_type' => 'expense'],
            ['code' => '5101', 'name' => 'Beban Gaji', 'account_type' => 'expense'],
            ['code' => '5102', 'name' => 'Beban Listrik dan Air', 'account_type' => 'expense'],
            ['code' => '5103', 'name' => 'Beban Sewa', 'account_type' => 'expense'],
            ['code' => '5104', 'name' => 'Beban Penyesuaian Stok', 'account_type' => 'expense'],
        ];
    }

    public function ensureDefaultAccounts(int $tenantId): void
    {
        foreach (self::defaultChartOfAccounts() as $item) {
            Account::query()->firstOrCreate(
                ['tenant_id' => $tenantId, 'code' => $item['code']],
                ['name' => $item['name'], 'account_type' => $item['account_type'], 'is_active' => true]
            );
        }
    }

    public function accountByCode(int $tenantId, string $code): Account
    {
        $this->ensureDefaultAccounts($tenantId);

        return Account::query()
            ->where('tenant_id', $tenantId)
            ->where('code', $code)
            ->firstOrFail();
    }

    /**
     * Post a balanced double-entry journal transaction idempotently.
     *
     * @param  array<int, array{account_id: int, debit: float|int|string, credit: float|int|string}>  $lines
     */
    public function postJournal(
        int $tenantId,
        ?int $branchId,
        ?int $createdBy,
        string $transactionType,
        string $transactionDate,
        string $description,
        array $lines,
        ?string $sourceType = null,
        ?int $sourceId = null,
        ?string $idempotencyKey = null,
    ): FinancialTransaction {
        if ($idempotencyKey !== null) {
            $existing = FinancialTransaction::query()
                ->where('tenant_id', $tenantId)
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($existing) {
                return $existing;
            }
        }

        if (count($lines) < 2) {
            throw new InvalidArgumentException('Jurnal minimal harus memiliki dua baris debit dan kredit.');
        }

        $totalDebit = 0.0;
        $totalCredit = 0.0;
        foreach ($lines as $line) {
            $debit = round((float) ($line['debit'] ?? 0), 2);
            $credit = round((float) ($line['credit'] ?? 0), 2);
            if ($debit < 0 || $credit < 0) {
                throw new InvalidArgumentException('Nilai debit atau kredit tidak boleh negatif.');
            }
            if ($debit === 0.0 && $credit === 0.0) {
                throw new InvalidArgumentException('Setiap baris jurnal harus memiliki nilai debit atau kredit.');
            }
            $totalDebit += $debit;
            $totalCredit += $credit;
        }

        if (abs($totalDebit - $totalCredit) > 0.01) {
            throw new InvalidArgumentException(sprintf(
                'Jurnal tidak seimbang: Total Debit (%s) != Total Kredit (%s).',
                number_format($totalDebit, 2),
                number_format($totalCredit, 2)
            ));
        }

        return DB::transaction(function () use (
            $tenantId,
            $branchId,
            $createdBy,
            $transactionType,
            $transactionDate,
            $description,
            $lines,
            $sourceType,
            $sourceId,
            $idempotencyKey
        ): FinancialTransaction {
            if ($idempotencyKey !== null) {
                $existing = FinancialTransaction::query()
                    ->where('tenant_id', $tenantId)
                    ->where('idempotency_key', $idempotencyKey)
                    ->first();

                if ($existing) {
                    return $existing;
                }
            }

            $number = $this->nextTransactionNumber($tenantId);

            $transaction = FinancialTransaction::query()->create([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'created_by' => $createdBy,
                'transaction_number' => $number,
                'transaction_type' => $transactionType,
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'idempotency_key' => $idempotencyKey,
                'transaction_date' => $transactionDate,
                'description' => $description,
                'status' => 'posted',
            ]);

            foreach ($lines as $line) {
                FinancialTransactionItem::query()->create([
                    'financial_transaction_id' => $transaction->id,
                    'account_id' => $line['account_id'],
                    'debit' => round((float) $line['debit'], 2),
                    'credit' => round((float) $line['credit'], 2),
                ]);
            }

            return $transaction->load('items.account');
        });
    }

    public function reverseJournal(FinancialTransaction $original, ?int $userId = null): FinancialTransaction
    {
        $idempotencyKey = 'reverse-journal-'.$original->id;
        $original->loadMissing('items');

        $lines = $original->items->map(fn (FinancialTransactionItem $item): array => [
            'account_id' => $item->account_id,
            'debit' => (float) $item->credit,
            'credit' => (float) $item->debit,
        ])->all();

        return $this->postJournal(
            tenantId: $original->tenant_id,
            branchId: $original->branch_id,
            createdBy: $userId,
            transactionType: 'reversal',
            transactionDate: now()->toDateString(),
            description: 'Pembalikan jurnal '.$original->transaction_number.' - '.$original->description,
            lines: $lines,
            sourceType: FinancialTransaction::class,
            sourceId: $original->id,
            idempotencyKey: $idempotencyKey,
        );
    }

    private function nextTransactionNumber(int $tenantId): string
    {
        $datePrefix = now()->format('Ymd');
        $count = FinancialTransaction::query()
            ->where('tenant_id', $tenantId)
            ->where('transaction_number', 'like', "JRN-{$datePrefix}-%")
            ->count() + 1;

        return sprintf('JRN-%s-%04d', $datePrefix, $count);
    }
}
