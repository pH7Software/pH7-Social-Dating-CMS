<?php

declare(strict_types=1);

namespace PH7\Test\Unit\App\System\Module\Payment;

use PH7\Framework\Mvc\Model\Engine\Db;
use PH7\PaymentModel;
use PHPUnit\Framework\TestCase;

final class CheckoutActivityTest extends TestCase
{
    private \PDO $oDatabase;
    private PaymentModel $oModel;

    protected function setUp(): void
    {
        if (!in_array('sqlite', \PDO::getAvailableDrivers(), true)) {
            self::markTestSkipped('The checkout fixture requires PDO SQLite.');
        }

        require_once PH7_PATH_SYS_MOD . 'payment/models/PaymentModel.php';
        $this->oDatabase = new \PDO('sqlite::memory:');
        $this->oDatabase->exec('CREATE TABLE site_payment_transactions (
            provider TEXT, sandbox INTEGER, status TEXT, created_at TEXT, expected_amount DECIMAL(12,2), expected_currency TEXT,
            profile_id INTEGER NOT NULL, completed_at TEXT
        )');
        (new \ReflectionProperty(Db::class, 'oInstance'))->setValue(null, (new \ReflectionClass(Db::class))->newInstanceWithoutConstructor());
        (new \ReflectionProperty(Db::class, 'oDb'))->setValue(null, $this->oDatabase);
        (new \ReflectionProperty(Db::class, 'sPrefix'))->setValue(null, 'site_');
        $this->oModel = (new \ReflectionClass(PaymentModel::class))->newInstanceWithoutConstructor();
    }

    public function testOnlyLiveCheckoutsWithinTheCreationWindowContribute(): void
    {
        $this->oDatabase->exec("INSERT INTO site_payment_transactions VALUES
            ('paypal', 0, 'completed', '2026-01-01 00:00:00', 10.25, 'USD', 1, '2026-01-01 00:00:00'),
            ('paypal', 0, 'completed', '2026-01-02 00:00:00', 12.50, 'USD', 2, '2026-01-02 00:00:00'),
            ('paypal', 0, 'pending', '2026-01-07 23:59:59', 99, 'USD', 3, NULL),
            ('paypal', 0, 'pending', '2026-01-05 09:00:00', 80, 'EUR', 4, NULL),
            ('paypal', 1, 'completed', '2026-01-02 00:00:00', 50, 'USD', 5, '2026-01-02 00:00:00'),
            ('other', 0, 'completed', '2026-01-02 00:00:00', 50, 'USD', 6, '2026-01-02 00:00:00'),
            ('paypal', 0, 'completed', '2026-01-08 00:00:00', 50, 'USD', 7, '2026-01-08 00:00:00'),
            ('paypal', 0, 'pending', '2025-12-31 23:59:59', 50, 'USD', 8, NULL)");

        $aRows = $this->oModel->getPayPalActivity('2026-01-01 00:00:00', '2026-01-08 00:00:00');
        self::assertCount(2, $aRows);
        self::assertSame('EUR', $aRows[0]->currency);
        self::assertSame(0.0, (float)$aRows[0]->gross);
        self::assertSame('USD', $aRows[1]->currency);
        self::assertSame(3, (int)$aRows[1]->attempts);
        self::assertSame(2, (int)$aRows[1]->confirmed);
        self::assertSame(1, (int)$aRows[1]->pending);
        self::assertSame(2, (int)$aRows[1]->payers);
        self::assertSame(0, (int)$aRows[1]->returning_payers);
        self::assertSame(22.75, (float)$aRows[1]->gross);
    }

    public function testPayingMembersAreDistinctAndEarlierPaymentsMustBeConfirmedBeforeTheWindow(): void
    {
        $this->oDatabase->exec("INSERT INTO site_payment_transactions VALUES
            ('paypal', 0, 'completed', '2025-12-30', 25, 'EUR', 1, '2025-12-31 23:59:59'),
            ('paypal', 0, 'completed', '2025-12-31', 10, 'USD', 2, '2026-01-01 00:00:00'),
            ('paypal', 1, 'completed', '2025-12-30', 10, 'USD', 2, '2025-12-30'),
            ('other', 0, 'completed', '2025-12-30', 10, 'USD', 2, '2025-12-30'),
            ('paypal', 0, 'pending', '2025-12-30', 10, 'USD', 2, NULL),
            ('paypal', 0, 'completed', '2026-01-02', 10, 'USD', 1, '2026-01-02'),
            ('paypal', 0, 'completed', '2026-01-03', 20, 'USD', 1, '2026-01-03'),
            ('paypal', 0, 'completed', '2026-01-04', 30, 'USD', 2, '2026-01-04'),
            ('paypal', 0, 'pending', '2026-01-05', 50, 'USD', 3, NULL),
            ('paypal', 0, 'pending', '2026-01-05', 10, 'EUR', 1, NULL)");

        $aRows = $this->oModel->getPayPalActivity('2026-01-01 00:00:00', '2026-01-08 00:00:00');
        self::assertCount(2, $aRows);
        self::assertSame(0, (int)$aRows[0]->payers);
        self::assertSame(0, (int)$aRows[0]->returning_payers);
        self::assertSame(3, (int)$aRows[1]->confirmed);
        self::assertSame(2, (int)$aRows[1]->payers);
        self::assertSame(1, (int)$aRows[1]->returning_payers);
        self::assertSame(60.0, (float)$aRows[1]->gross);
    }

    public function testEmptyHistoryReturnsNoCurrencies(): void
    {
        self::assertSame([], $this->oModel->getPayPalActivity('2026-01-01 00:00:00', '2026-01-08 00:00:00'));
    }

    public function testMonthlyReceiptsFollowCompletionAndCountTheSamePayerOncePerCurrency(): void
    {
        $this->oDatabase->exec("INSERT INTO site_payment_transactions VALUES
            ('paypal', 0, 'completed', '2027-12-31 22:00:00', 20.20, 'USD', 1, '2028-01-01 00:00:00'),
            ('paypal', 0, 'completed', '2028-01-20', 10, 'USD', 1, '2028-01-28'),
            ('paypal', 0, 'completed', '2028-01-21', 40, 'USD', 2, '2028-01-31 23:59:59'),
            ('paypal', 0, 'completed', '2028-01-31', 6.25, 'USD', 1, '2028-02-01 00:00:00'),
            ('paypal', 0, 'completed', '2028-02-14', 7.25, 'USD', 1, '2028-02-29 23:59:59'),
            ('paypal', 0, 'completed', '2028-02-10', 9, 'USD', 3, '2028-02-11'),
            ('paypal', 0, 'completed', '2028-02-12', 15, 'EUR', 2, '2028-02-12'),
            ('paypal', 0, 'completed', '2028-01-10', 20, 'CAD', 1, '2028-01-10')");

        $aReport = $this->oModel->getMonthlyPayPalActivity(new \DateTimeImmutable('2028-03-31 23:59:59'));
        self::assertSame('2028-01', $aReport['earlier']);
        self::assertSame('2028-02', $aReport['later']);
        self::assertSame(['CAD', 'EUR', 'USD'], array_column($aReport['rows'], 'currency'));
        [$oCad, $oEur, $oUsd] = $aReport['rows'];

        self::assertSame(1, (int)$oCad->earlier_first_payers);
        self::assertSame(0, (int)$oCad->later_first_payers);
        self::assertSame(2, (int)$oUsd->earlier_first_payers);
        self::assertSame(1, (int)$oUsd->later_first_payers);
        self::assertSame(0, (int)$oEur->later_first_payers);
        self::assertSame(0, (int)$oCad->later_payers);
        self::assertSame(0.0, (float)$oCad->later_gross);
        self::assertSame(0, (int)$oEur->earlier_payers);
        self::assertSame(0, (int)$oEur->both_payers);
        self::assertSame(0.0, (float)$oEur->repeat_gross);
        self::assertSame(2, (int)$oUsd->earlier_payers);
        self::assertSame(2, (int)$oUsd->later_payers);
        self::assertSame(1, (int)$oUsd->both_payers);
        self::assertEqualsWithDelta(70.20, (float)$oUsd->earlier_gross, 0.001);
        self::assertSame(22.5, (float)$oUsd->later_gross);
        self::assertSame(13.5, (float)$oUsd->repeat_gross);
        self::assertArrayNotHasKey('profile_id', (array)$oUsd);
    }

    public function testFirstRecordedPayersUseLiveHistoryAcrossCurrenciesAndMonths(): void
    {
        $this->oDatabase->exec("INSERT INTO site_payment_transactions VALUES
            ('paypal', 0, 'completed', '2024-10-01', 20, 'EUR', 1, '2024-10-02'),
            ('paypal', 0, 'completed', '2026-12-01', 20, 'USD', 1, '2026-12-01'),
            ('paypal', 1, 'completed', '2026-11-04', 20, 'EUR', 2, '2026-11-04'),
            ('other', 0, 'completed', '2026-11-05', 20, 'EUR', 2, '2026-11-05'),
            ('paypal', 0, 'completed', '2026-11-30', 20, 'USD', 2, '2026-12-01'),
            ('paypal', 0, 'completed', '2026-12-02', 20, 'USD', 2, '2026-12-02'),
            ('paypal', 0, 'completed', '2027-01-06', 20, 'EUR', 2, '2027-01-06'),
            ('paypal', 0, 'pending', '2026-11-03', 20, 'USD', 3, NULL),
            ('paypal', 0, 'completed', '2027-01-01', 20, 'USD', 3, '2027-01-01')");

        $aReport = $this->oModel->getMonthlyPayPalActivity(new \DateTimeImmutable('2027-02-01'));
        [$oEur, $oUsd] = $aReport['rows'];
        self::assertSame(2, (int)$oUsd->earlier_payers);
        self::assertSame(1, (int)$oUsd->earlier_first_payers);
        self::assertSame(1, (int)$oUsd->later_first_payers);
        self::assertSame(1, (int)$oEur->later_payers);
        self::assertSame(0, (int)$oEur->later_first_payers);
    }

    public function testFullMonthsExcludeUnconfirmedPaymentsAndCrossTheYearBoundary(): void
    {
        $this->oDatabase->exec("INSERT INTO site_payment_transactions VALUES
            ('paypal', 0, 'completed', '2026-11-30', 20, 'USD', 1, '2026-11-30 23:59:59'),
            ('paypal', 0, 'completed', '2027-01-29', 20, 'USD', 1, '2027-02-01 00:00:00'),
            ('paypal', 0, 'pending', '2026-12-03', 20, 'USD', 2, NULL),
            ('paypal', 0, 'completed', '2026-12-03', 20, 'USD', 2, NULL),
            ('paypal', 0, 'pending', '2026-12-04', 20, 'USD', 2, '2026-12-31'),
            ('paypal', 1, 'completed', '2026-12-05', 20, 'USD', 2, '2026-12-31'),
            ('other', 0, 'completed', '2027-01-02', 20, 'USD', 2, '2027-01-03')");

        $aReport = $this->oModel->getMonthlyPayPalActivity(new \DateTimeImmutable('2027-02-01 00:00:00'));
        self::assertSame(['earlier' => '2026-12', 'later' => '2027-01', 'rows' => []], $aReport);
    }
}
