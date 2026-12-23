<?php

namespace App\Services;

use App\Models\BalanceSheetPeriod;
use App\Models\BalanceSheetTransaction;
use App\Models\Expense;
use App\Models\FundraisingDonation;
use App\Models\MonthlyFeeDue;
use App\Models\OtherFeePayment;
use App\Models\Payment;
use App\Models\PaymentTransaction;
use App\Models\SchemeFeeDue;
use App\Models\Unit;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class BalanceSheetService
{
    /**
     * Resolve whether a payment method belongs to CASH or BANK book.
     */
    public function resolveBookType(?string $method): string
    {
        $normalized = strtoupper(trim((string) $method));

        if ($normalized === '' || in_array($normalized, ['CASH', 'MANUAL', 'OFFLINE'], true)) {
            return 'CASH';
        }

        return 'BANK';
    }

    /**
     * Automatically fetch and categorize existing payment and expense records
     * into balance_sheet_transactions without creating duplicate entries.
     */
    public function syncExistingTransactions(): array
    {
        $imported = 0;

        // 1. Mobile App PaymentTransactions (type: 1=Monthly, 2=Other, 3=Fundraising, 4=Scheme)
        $appTxns = PaymentTransaction::with('user.memberProfile')
            ->where('status', 'SUCCESS')
            ->get();

        $appSchemeRefs  = [];
        $appMonthlyRefs = [];
        $appOtherKeys   = [];
        $appFundKeys    = [];

        foreach ($appTxns as $tx) {
            if ((int) $tx->type === 4) {
                $appSchemeRefs[$tx->reference_id] = true;
            } elseif ((int) $tx->type === 1) {
                $appMonthlyRefs[$tx->reference_id] = true;
            } elseif ((int) $tx->type === 2) {
                $appOtherKeys[$tx->user_id . '|' . $tx->reference_id] = true;
            } elseif ((int) $tx->type === 3) {
                $appFundKeys[$tx->user_id . '|' . $tx->reference_id . '|' . ($tx->gateway_transaction_id ?? '')] = true;
            }

            $category = match ((int) $tx->type) {
                1       => 'Monthly Fees',
                2       => 'Other Fees',
                3       => 'Fundraising',
                4       => 'Scheme Fees',
                default => 'App Payments',
            };

            $method = strtoupper(trim((string) $tx->method)) ?: 'ONLINE';
            $bookType = $method === 'CASH' ? 'CASH' : 'BANK';

            $created = $this->upsertSynced([
                'unit_id'          => $tx->user?->memberProfile?->unit_id,
                'source_type'      => 'payment_transaction',
                'source_id'        => $tx->id,
                'transaction_date' => $tx->paid_date?->toDateString() ?? $tx->created_at?->toDateString() ?? now()->toDateString(),
                'type'             => 'INCOME',
                'category'         => $category,
                'description'      => $tx->title ?: ($category . ' (App Payment)'),
                'amount'           => $tx->amount,
                'book_type'        => $bookType,
                'payment_method'   => $method,
                'reference_number' => $tx->gateway_transaction_id ?: ('TXN-' . $tx->id),
                'party_name'       => $tx->user?->name ?? 'Member',
                'is_app_payment'   => true,
                'is_manual'        => false,
                'created_by'       => $tx->user_id,
            ]);

            if ($created) {
                $imported++;
            }
        }

        // 2. Payments table (Membership, Event, Renewal)
        $paymentRelations = ['user', 'memberProfile.user'];
        if (class_exists(\App\Models\MembershipPlan::class)) {
            $paymentRelations[] = 'plan';
        }
        $payments = Payment::with($paymentRelations)
            ->where('status', 'SUCCESS')
            ->get();

        foreach ($payments as $p) {
            $pType = strtoupper(trim((string) $p->payment_type));
            $category = match ($pType) {
                'MEMBERSHIP', 'RENEWAL' => 'Membership Fees',
                'EVENT'                 => 'Event Fees',
                default                 => 'Other Income',
            };

            $method = strtoupper(trim((string) $p->payment_method)) ?: 'MANUAL';
            $bookType = $method === 'MANUAL' ? 'CASH' : 'BANK';
            $isApp = in_array($method, ['RAZORPAY', 'UPI', 'CARD', 'NETBANKING', 'ONLINE'], true);

            $desc = ucfirst(strtolower($pType ?: 'Payment'));
            if (class_exists(\App\Models\MembershipPlan::class) && $p->plan) {
                $desc .= ' — ' . $p->plan->name;
            }

            $created = $this->upsertSynced([
                'unit_id'          => $p->memberProfile?->unit_id ?? $p->user?->memberProfile?->unit_id,
                'source_type'      => 'payment',
                'source_id'        => $p->id,
                'transaction_date' => $p->paid_at?->toDateString() ?? $p->created_at?->toDateString() ?? now()->toDateString(),
                'type'             => 'INCOME',
                'category'         => $category,
                'description'      => $desc,
                'amount'           => $p->amount,
                'book_type'        => $bookType,
                'payment_method'   => $method,
                'reference_number' => $p->transaction_id ?: $p->razorpay_payment_id ?: ('PAY-' . $p->id),
                'party_name'       => $p->user?->name ?? $p->memberProfile?->user?->name ?? 'Member',
                'is_app_payment'   => $isApp,
                'is_manual'        => false,
                'created_by'       => $p->user_id,
                'notes'            => $p->notes,
            ]);

            if ($created) {
                $imported++;
            }
        }

        // 3. Admin-recorded SchemeFeeDues (skip any already synced via PaymentTransaction)
        $schemeDues = SchemeFeeDue::with(['scheme', 'memberProfile.user', 'thirdPartyMember'])
            ->where('status', 'PAID')
            ->get();

        foreach ($schemeDues as $due) {
            if (isset($appSchemeRefs['si' . $due->id])) {
                continue;
            }

            $method = strtoupper(trim((string) ($due->payment_method ?: 'CASH')));
            $created = $this->upsertSynced([
                'unit_id'          => $due->memberProfile?->unit_id ?? $due->thirdPartyMember?->unit_id,
                'source_type'      => 'scheme_fee_due',
                'source_id'        => $due->id,
                'transaction_date' => $due->paid_date?->toDateString() ?? $due->updated_at?->toDateString() ?? now()->toDateString(),
                'type'             => 'INCOME',
                'category'         => 'Scheme Fees',
                'description'      => ($due->scheme?->title ?? 'Scheme') . ' · ' . ($due->month_year ?: ($due->due_date?->format('M Y') ?? '')),
                'amount'           => $due->amount,
                'book_type'        => $this->resolveBookType($method),
                'payment_method'   => $method,
                'reference_number' => 'SCH-' . $due->id,
                'party_name'       => $due->payer_name,
                'is_app_payment'   => false,
                'is_manual'        => false,
                'notes'            => $due->notes,
            ]);

            if ($created) {
                $imported++;
            }
        }

        // 4. OtherFeePayments marked PAID outside mobile app
        $otherPayments = OtherFeePayment::with(['otherFee', 'memberProfile.user'])
            ->where('status', 'PAID')
            ->get();

        foreach ($otherPayments as $op) {
            $userId = $op->memberProfile?->user_id;
            if ($userId && isset($appOtherKeys[$userId . '|of' . $op->other_fee_id])) {
                continue;
            }

            $amount = (float) ($op->otherFee?->amount ?? 0);
            if ($amount <= 0) {
                continue;
            }

            $created = $this->upsertSynced([
                'unit_id'          => $op->memberProfile?->unit_id,
                'source_type'      => 'other_fee_payment',
                'source_id'        => $op->id,
                'transaction_date' => $op->paid_date?->toDateString() ?? $op->updated_at?->toDateString() ?? now()->toDateString(),
                'type'             => 'INCOME',
                'category'         => 'Other Fees',
                'description'      => $op->otherFee?->title ?? 'Other Fee',
                'amount'           => $amount,
                'book_type'        => 'CASH',
                'payment_method'   => 'CASH',
                'reference_number' => 'OF-' . $op->id,
                'party_name'       => $op->memberProfile?->user?->name ?? 'Member',
                'is_app_payment'   => false,
                'is_manual'        => false,
            ]);

            if ($created) {
                $imported++;
            }
        }

        // 5. MonthlyFeeDues marked PAID outside mobile app
        $monthlyDues = MonthlyFeeDue::with('memberProfile.user')
            ->where('status', 'PAID')
            ->get();

        foreach ($monthlyDues as $md) {
            if (isset($appMonthlyRefs['mf' . $md->id])) {
                continue;
            }

            $created = $this->upsertSynced([
                'unit_id'          => $md->memberProfile?->unit_id,
                'source_type'      => 'monthly_fee_due',
                'source_id'        => $md->id,
                'transaction_date' => $md->paid_date?->toDateString() ?? $md->updated_at?->toDateString() ?? now()->toDateString(),
                'type'             => 'INCOME',
                'category'         => 'Monthly Fees',
                'description'      => 'Monthly Fee · ' . ($md->month_year ?: ($md->due_date?->format('M Y') ?? '')),
                'amount'           => $md->amount,
                'book_type'        => 'CASH',
                'payment_method'   => 'CASH',
                'reference_number' => 'MF-' . $md->id,
                'party_name'       => $md->memberProfile?->user?->name ?? 'Member',
                'is_app_payment'   => false,
                'is_manual'        => false,
            ]);

            if ($created) {
                $imported++;
            }
        }

        // 6. FundraisingDonations recorded outside mobile app
        $donations = FundraisingDonation::with(['campaign', 'user.memberProfile'])
            ->where('status', 'SUCCESS')
            ->get();

        foreach ($donations as $don) {
            $key = $don->user_id . '|c' . $don->campaign_id . '|' . ($don->gateway_transaction_id ?? '');
            if (isset($appFundKeys[$key])) {
                continue;
            }

            $method = strtoupper(trim((string) ($don->payment_method ?: 'ONLINE')));
            $created = $this->upsertSynced([
                'unit_id'          => $don->user?->memberProfile?->unit_id,
                'source_type'      => 'fundraising_donation',
                'source_id'        => $don->id,
                'transaction_date' => $don->created_at?->toDateString() ?? now()->toDateString(),
                'type'             => 'INCOME',
                'category'         => 'Fundraising',
                'description'      => $don->campaign?->title ?? 'Fundraising Contribution',
                'amount'           => $don->amount,
                'book_type'        => $this->resolveBookType($method),
                'payment_method'   => $method,
                'reference_number' => $don->gateway_transaction_id ?: ('DON-' . $don->id),
                'party_name'       => $don->user?->name ?? 'Donor',
                'is_app_payment'   => $method !== 'CASH',
                'is_manual'        => false,
                'created_by'       => $don->user_id,
            ]);

            if ($created) {
                $imported++;
            }
        }

        // 7. Expenses table (status = PAID)
        $expenses = Expense::with('createdBy')
            ->where('status', 'PAID')
            ->get();

        foreach ($expenses as $exp) {
            $method = strtoupper(trim((string) ($exp->payment_method ?: 'CASH')));
            $created = $this->upsertSynced([
                'unit_id'          => $exp->unit_id,
                'source_type'      => 'expense',
                'source_id'        => $exp->id,
                'transaction_date' => $exp->expense_date?->toDateString() ?? $exp->created_at?->toDateString() ?? now()->toDateString(),
                'type'             => 'EXPENSE',
                'category'         => $exp->category ?: 'Others',
                'description'      => $exp->title,
                'amount'           => $exp->amount,
                'book_type'        => $this->resolveBookType($method),
                'payment_method'   => $method,
                'reference_number' => 'EXP-' . $exp->id,
                'party_name'       => $exp->paid_to ?: '—',
                'is_app_payment'   => false,
                'is_manual'        => false,
                'created_by'       => $exp->created_by,
            ]);

            if ($created) {
                $imported++;
            }
        }

        return ['imported' => $imported];
    }

    /**
     * Insert a synced transaction only if (source_type, source_id) does not already exist.
     */
    private function upsertSynced(array $data): bool
    {
        $existing = BalanceSheetTransaction::where('source_type', $data['source_type'])
            ->where('source_id', $data['source_id'])
            ->first();

        if ($existing) {
            if ($existing->unit_id === null && !empty($data['unit_id'])) {
                $existing->update(['unit_id' => $data['unit_id']]);
            }
            return false;
        }

        BalanceSheetTransaction::create($data);

        return true;
    }

    /**
     * Build complete Balance Sheet summary, P&L, Cash Book, Bank Book, and Breakdowns
     * for a selected date range, optional opening balance period, and optional unit.
     */
    public function buildReport(?string $dateFrom, ?string $dateTo, ?BalanceSheetPeriod $period = null, ?int $unitId = null): array
    {
        $transactions = BalanceSheetTransaction::with(['createdBy', 'unit'])
            ->when($unitId, fn ($q) => $q->where('unit_id', $unitId))
            ->when($dateFrom, fn ($q) => $q->whereDate('transaction_date', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('transaction_date', '<=', $dateTo))
            ->orderBy('transaction_date')
            ->orderBy('id')
            ->get();

        $incomeTxns  = $transactions->where('type', 'INCOME');
        $expenseTxns = $transactions->where('type', 'EXPENSE');

        // Income Breakdown by Category
        $incomeByCategory = $incomeTxns->groupBy('category')->map(function (Collection $items, string $cat) {
            return [
                'category' => $cat,
                'count'    => $items->count(),
                'total'    => (float) $items->sum('amount'),
            ];
        })->sortByDesc('total')->values();

        // Expense Breakdown by Category
        $expenseByCategory = $expenseTxns->groupBy('category')->map(function (Collection $items, string $cat) {
            return [
                'category' => $cat,
                'count'    => $items->count(),
                'total'    => (float) $items->sum('amount'),
            ];
        })->sortByDesc('total')->values();

        $totalIncome       = (float) $incomeTxns->sum('amount');
        $totalExpenses     = (float) $expenseTxns->sum('amount');
        $appPaymentsTotal  = (float) $incomeTxns->where('is_app_payment', true)->sum('amount');
        $schemeFeesTotal   = (float) $incomeTxns->where('category', 'Scheme Fees')->sum('amount');
        $otherFeesTotal    = (float) $incomeTxns->where('category', 'Other Fees')->sum('amount');
        $membershipTotal   = (float) $incomeTxns->whereIn('category', ['Membership Fees', 'Monthly Fees'])->sum('amount');
        $fundraisingTotal  = (float) $incomeTxns->where('category', 'Fundraising')->sum('amount');

        $netProfitLoss = $totalIncome - $totalExpenses;

        // Opening Balances
        if (!$period && $dateFrom && $dateTo) {
            $period = BalanceSheetPeriod::whereDate('start_date', '<=', $dateFrom)
                ->whereDate('end_date', '>=', $dateTo)
                ->latest('id')
                ->first();
        }

        $openingCash  = (float) ($period?->opening_cash ?? 0);
        $openingBank  = (float) ($period?->opening_bank ?? 0);
        $totalOpening = $openingCash + $openingBank;

        // Build Cash Book & Bank Book with running balances
        $cashRunning = $openingCash;
        $bankRunning = $openingBank;

        $cashReceipts    = 0.0;
        $cashPayments    = 0.0;
        $bankDeposits    = 0.0;
        $bankWithdrawals = 0.0;

        $cashBookRows = [];
        $bankBookRows = [];

        foreach ($transactions as $txn) {
            $amount = (float) $txn->amount;

            if ($txn->type === 'INCOME') {
                if ($txn->book_type === 'CASH') {
                    $cashReceipts += $amount;
                    $cashRunning  += $amount;
                    $cashBookRows[] = [
                        'transaction' => $txn,
                        'direction'   => 'IN',
                        'inflow'      => $amount,
                        'outflow'     => 0.0,
                        'balance'     => $cashRunning,
                    ];
                } else {
                    $bankDeposits += $amount;
                    $bankRunning  += $amount;
                    $bankBookRows[] = [
                        'transaction' => $txn,
                        'direction'   => 'IN',
                        'inflow'      => $amount,
                        'outflow'     => 0.0,
                        'balance'     => $bankRunning,
                    ];
                }
            } elseif ($txn->type === 'EXPENSE') {
                if ($txn->book_type === 'CASH') {
                    $cashPayments += $amount;
                    $cashRunning  -= $amount;
                    $cashBookRows[] = [
                        'transaction' => $txn,
                        'direction'   => 'OUT',
                        'inflow'      => 0.0,
                        'outflow'     => $amount,
                        'balance'     => $cashRunning,
                    ];
                } else {
                    $bankWithdrawals += $amount;
                    $bankRunning     -= $amount;
                    $bankBookRows[] = [
                        'transaction' => $txn,
                        'direction'   => 'OUT',
                        'inflow'      => 0.0,
                        'outflow'     => $amount,
                        'balance'     => $bankRunning,
                    ];
                }
            } elseif ($txn->type === 'TRANSFER') {
                if ($txn->transfer_direction === 'CASH_TO_BANK') {
                    // Cash decreases, Bank increases
                    $cashPayments += $amount;
                    $cashRunning  -= $amount;
                    $cashBookRows[] = [
                        'transaction' => $txn,
                        'direction'   => 'OUT',
                        'inflow'      => 0.0,
                        'outflow'     => $amount,
                        'balance'     => $cashRunning,
                    ];

                    $bankDeposits += $amount;
                    $bankRunning  += $amount;
                    $bankBookRows[] = [
                        'transaction' => $txn,
                        'direction'   => 'IN',
                        'inflow'      => $amount,
                        'outflow'     => 0.0,
                        'balance'     => $bankRunning,
                    ];
                } elseif ($txn->transfer_direction === 'BANK_TO_CASH') {
                    // Bank decreases, Cash increases
                    $bankWithdrawals += $amount;
                    $bankRunning     -= $amount;
                    $bankBookRows[] = [
                        'transaction' => $txn,
                        'direction'   => 'OUT',
                        'inflow'      => 0.0,
                        'outflow'     => $amount,
                        'balance'     => $bankRunning,
                    ];

                    $cashReceipts += $amount;
                    $cashRunning  += $amount;
                    $cashBookRows[] = [
                        'transaction' => $txn,
                        'direction'   => 'IN',
                        'inflow'      => $amount,
                        'outflow'     => 0.0,
                        'balance'     => $cashRunning,
                    ];
                }
            }
        }

        $closingCash  = $cashRunning;
        $closingBank  = $bankRunning;
        $totalClosing = $closingCash + $closingBank;

        return [
            'dateFrom'          => $dateFrom,
            'dateTo'            => $dateTo,
            'period'            => $period,
            'transactions'      => $transactions->sortByDesc('transaction_date')->values(),
            'incomeTxns'        => $incomeTxns->sortByDesc('transaction_date')->values(),
            'expenseTxns'       => $expenseTxns->sortByDesc('transaction_date')->values(),
            'incomeByCategory'  => $incomeByCategory,
            'expenseByCategory' => $expenseByCategory,
            'totalIncome'       => $totalIncome,
            'totalExpenses'     => $totalExpenses,
            'netProfitLoss'     => $netProfitLoss,
            'isProfit'          => $netProfitLoss >= 0,
            'appPaymentsTotal'  => $appPaymentsTotal,
            'schemeFeesTotal'   => $schemeFeesTotal,
            'otherFeesTotal'    => $otherFeesTotal,
            'membershipTotal'   => $membershipTotal,
            'fundraisingTotal'  => $fundraisingTotal,
            'openingCash'       => $openingCash,
            'openingBank'       => $openingBank,
            'totalOpening'      => $totalOpening,
            'cashReceipts'      => $cashReceipts,
            'cashPayments'      => $cashPayments,
            'closingCash'       => $closingCash,
            'bankDeposits'      => $bankDeposits,
            'bankWithdrawals'   => $bankWithdrawals,
            'closingBank'       => $closingBank,
            'totalClosing'      => $totalClosing,
            'cashBookRows'      => array_reverse($cashBookRows),
            'bankBookRows'      => array_reverse($bankBookRows),
        ];
    }

    /**
     * Build unit-wise financial summary rows for all units.
     */
    public function buildUnitSummaries(): Collection
    {
        $stats = BalanceSheetTransaction::query()
            ->whereNotNull('unit_id')
            ->select(
                'unit_id',
                DB::raw("SUM(CASE WHEN type = 'INCOME' THEN amount ELSE 0 END) as total_income"),
                DB::raw("SUM(CASE WHEN type = 'EXPENSE' THEN amount ELSE 0 END) as total_expenses"),
                DB::raw("COUNT(*) as entries_count")
            )
            ->groupBy('unit_id')
            ->get()
            ->keyBy('unit_id');

        return Unit::with('district')
            ->orderBy('name')
            ->get()
            ->map(function (Unit $unit) use ($stats) {
                $row = $stats->get($unit->id);
                $income = (float) ($row->total_income ?? 0);
                $expenses = (float) ($row->total_expenses ?? 0);

                return [
                    'unit'           => $unit,
                    'total_income'   => $income,
                    'total_expenses' => $expenses,
                    'profit_loss'    => $income - $expenses,
                    'entries_count'  => (int) ($row->entries_count ?? 0),
                ];
            });
    }
}
