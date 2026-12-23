<?php

namespace Tests\Feature;

use App\Models\BalanceSheetPeriod;
use App\Models\BalanceSheetTransaction;
use App\Models\Expense;
use App\Models\FundraisingCampaign;
use App\Models\FundraisingDonation;
use App\Models\MemberProfile;
use App\Models\MonthlyFeeDue;
use App\Models\OtherFee;
use App\Models\OtherFeePayment;
use App\Models\Payment;
use App\Models\PaymentTransaction;
use App\Models\Scheme;
use App\Models\SchemeFeeDue;
use App\Models\User;
use App\Services\BalanceSheetService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BalanceSheetTest extends TestCase
{
    use RefreshDatabase;

    private function createSuperAdmin(): User
    {
        return User::create([
            'name'     => 'Super Admin',
            'email'    => 'admin@example.com',
            'password' => bcrypt('password'),
            'role'     => 'SUPER_ADMIN',
        ]);
    }

    public function test_syncs_all_income_and_expense_sources_without_duplicates(): void
    {
        $admin = $this->createSuperAdmin();
        $memberUser = User::create([
            'name'     => 'Test Member',
            'email'    => 'member@example.com',
            'password' => bcrypt('password'),
            'role'     => 'MEMBER',
        ]);
        $profile = MemberProfile::create([
            'user_id' => $memberUser->id,
        ]);

        // 1. Mobile App PaymentTransactions
        $scheme = Scheme::create([
            'title'       => 'Welfare Scheme',
            'amount'      => 500,
            'start_date'  => '2026-12-01',
            'is_active'   => true,
        ]);
        $appSchemeDue = SchemeFeeDue::create([
            'scheme_id'         => $scheme->id,
            'member_profile_id' => $profile->id,
            'amount'            => 500,
            'due_date'          => '2026-12-05',
            'status'            => 'PAID',
            'paid_date'         => '2026-12-05',
            'payment_method'    => 'UPI',
        ]);
        PaymentTransaction::create([
            'user_id'                => $memberUser->id,
            'type'                   => 4,
            'reference_id'           => 'si' . $appSchemeDue->id,
            'title'                  => 'Welfare Scheme · Dec 2026',
            'amount'                 => 500,
            'method'                 => 'UPI',
            'gateway_transaction_id' => 'GW-SCH-1',
            'status'                 => 'SUCCESS',
            'paid_date'              => '2026-12-05',
        ]);

        // Admin-recorded SchemeFeeDue (cash, not in PaymentTransaction)
        SchemeFeeDue::create([
            'scheme_id'         => $scheme->id,
            'member_profile_id' => $profile->id,
            'amount'            => 300,
            'due_date'          => '2026-12-06',
            'status'            => 'PAID',
            'paid_date'         => '2026-12-06',
            'payment_method'    => 'CASH',
        ]);

        // Other Fee (offline)
        $otherFee = OtherFee::create([
            'title'    => 'ID Card Fee',
            'amount'   => 150,
            'due_date' => '2026-12-07',
        ]);
        OtherFeePayment::create([
            'other_fee_id'      => $otherFee->id,
            'member_profile_id' => $profile->id,
            'status'            => 'PAID',
            'paid_date'         => '2026-12-07',
        ]);

        // Monthly Fee (offline)
        MonthlyFeeDue::create([
            'member_profile_id' => $profile->id,
            'amount'            => 200,
            'due_date'          => '2026-12-08',
            'status'            => 'PAID',
            'paid_date'         => '2026-12-08',
            'month_year'        => 'Dec 2026',
        ]);

        // Membership Payment
        Payment::create([
            'member_profile_id' => $profile->id,
            'user_id'           => $memberUser->id,
            'amount'            => 1000,
            'currency'          => 'INR',
            'status'            => 'SUCCESS',
            'payment_method'    => 'RAZORPAY',
            'payment_type'      => 'MEMBERSHIP',
            'transaction_id'    => 'PAY-MEM-1',
            'paid_at'           => '2026-12-09',
        ]);

        // Fundraising (App + Donation pair -> should only import once)
        $campaign = FundraisingCampaign::create([
            'title'         => 'Relief Fund',
            'target_amount' => 10000,
            'raised_amount' => 400,
            'status'        => 'ACTIVE',
        ]);
        FundraisingDonation::create([
            'campaign_id'            => $campaign->id,
            'user_id'                => $memberUser->id,
            'amount'                 => 400,
            'status'                 => 'SUCCESS',
            'payment_method'         => 'UPI',
            'gateway_transaction_id' => 'GW-FUND-1',
        ]);
        PaymentTransaction::create([
            'user_id'                => $memberUser->id,
            'type'                   => 3,
            'reference_id'           => 'c' . $campaign->id,
            'title'                  => 'Relief Fund',
            'amount'                 => 400,
            'method'                 => 'UPI',
            'gateway_transaction_id' => 'GW-FUND-1',
            'status'                 => 'SUCCESS',
            'paid_date'              => '2026-12-10',
        ]);

        // Paid Expense
        Expense::create([
            'title'          => 'Office Rent',
            'category'       => 'Administrative',
            'amount'         => 600,
            'expense_date'   => '2026-12-11',
            'paid_to'        => 'Landlord',
            'payment_method' => 'CASH',
            'status'         => 'PAID',
            'created_by'     => $admin->id,
        ]);

        $service = app(BalanceSheetService::class);
        $firstSync = $service->syncExistingTransactions();
        $this->assertSame(7, $firstSync['imported']);

        // Running sync again must not duplicate any entries
        $secondSync = $service->syncExistingTransactions();
        $this->assertSame(0, $secondSync['imported']);
        $this->assertSame(7, BalanceSheetTransaction::count());

        $report = $service->buildReport('2026-12-01', '2026-12-31');

        // Total income = 500 + 300 + 150 + 200 + 1000 + 400 = 2550
        $this->assertEquals(2550.0, $report['totalIncome']);
        $this->assertEquals(600.0, $report['totalExpenses']);
        $this->assertEquals(1950.0, $report['netProfitLoss']);
        $this->assertTrue($report['isProfit']);
        $this->assertEquals(800.0, $report['schemeFeesTotal']);
        $this->assertEquals(150.0, $report['otherFeesTotal']);
        $this->assertEquals(1200.0, $report['membershipTotal']);
        $this->assertEquals(400.0, $report['fundraisingTotal']);
        $this->assertEquals(1900.0, $report['appPaymentsTotal']);
    }

    public function test_opening_closing_balances_cash_bank_books_and_manual_transactions(): void
    {
        $admin = $this->createSuperAdmin();
        $this->actingAs($admin);

        // Set opening balance
        $this->post(route('admin.balance-sheet.opening-balance'), [
            'name'         => 'December 2026',
            'start_date'   => '2026-12-01',
            'end_date'     => '2026-12-31',
            'opening_cash' => 1000,
            'opening_bank' => 5000,
        ])->assertRedirect();

        // Add manual cash income (+500 cash)
        $this->post(route('admin.balance-sheet.transactions.store'), [
            'transaction_date' => '2026-12-02',
            'type'             => 'INCOME',
            'category'         => 'Other Income',
            'description'      => 'Cash Donation',
            'amount'           => 500,
            'book_type'        => 'CASH',
            'payment_method'   => 'CASH',
        ])->assertRedirect();

        // Add manual bank expense (-1200 bank)
        $this->post(route('admin.balance-sheet.transactions.store'), [
            'transaction_date' => '2026-12-03',
            'type'             => 'EXPENSE',
            'category'         => 'Utilities',
            'description'      => 'Internet Bill',
            'amount'           => 1200,
            'book_type'        => 'BANK',
            'payment_method'   => 'BANK_TRANSFER',
        ])->assertRedirect();

        // Add Cash -> Bank transfer (300)
        $this->post(route('admin.balance-sheet.transactions.store'), [
            'transaction_date'   => '2026-12-04',
            'type'               => 'TRANSFER',
            'category'           => 'Bank Deposit',
            'description'        => 'Deposit cash to bank',
            'amount'             => 300,
            'book_type'          => 'BANK',
            'transfer_direction' => 'CASH_TO_BANK',
        ])->assertRedirect();

        $period = BalanceSheetPeriod::first();
        $report = app(BalanceSheetService::class)->buildReport('2026-12-01', '2026-12-31', $period);

        $this->assertEquals(1000.0, $report['openingCash']);
        $this->assertEquals(5000.0, $report['openingBank']);
        $this->assertEquals(1200.0, $report['closingCash']); // 1000 + 500 - 300
        $this->assertEquals(4100.0, $report['closingBank']); // 5000 - 1200 + 300
        $this->assertEquals(5300.0, $report['totalClosing']);
        $this->assertEquals(500.0, $report['totalIncome']);
        $this->assertEquals(1200.0, $report['totalExpenses']);
        $this->assertEquals(-700.0, $report['netProfitLoss']);
        $this->assertFalse($report['isProfit']);

        // Dashboard, Overall, Unit, and CSV/PDF export routes respond 200
        $this->get(route('admin.balance-sheet'))->assertOk();
        $this->get(route('admin.balance-sheet.overall', ['period_id' => $period->id]))->assertOk();
        $this->get(route('admin.balance-sheet.export.csv', ['period_id' => $period->id]))->assertOk();
        $this->get(route('admin.balance-sheet.export.pdf', ['period_id' => $period->id]))->assertOk();
    }
}
