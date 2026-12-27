<?php

/**
 * @title          Payment Model Class
 *
 * @author         Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright      (c) 2012-2019, Pierre-Henry Soria. All Rights Reserved.
 * @license        MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 *
 * @version        1.1
 */

namespace PH7;

use PH7\Framework\Mvc\Model\Engine\Db;

class PaymentModel extends UserCoreModel
{
    public const PAYMENT_REJECTED = 0;
    public const PAYMENT_COMPLETED = 1;
    public const PAYMENT_ALREADY_COMPLETED = 2;

    private const PAYPAL_PROVIDER = 'paypal';
    private const PENDING_CHECKOUT_RETENTION_DAYS = 30;

    /**
     * Update a membership group.
     *
     * @param string $sSection
     * @param string $sValue
     * @param int    $iGroupId
     *
     * @return void
     */
    public function updateMembershipGroup($sSection, $sValue, $iGroupId)
    {
        $this->orm->update(DbTableName::MEMBERSHIP, $sSection, $sValue, 'groupId', $iGroupId);
    }

    /**
     * Add a membership group.
     *
     * @param array $aData the parameters for the insertion in database for the new membership
     *
     * @return void
     */
    public function addMembership(array $aData)
    {
        $this->orm->insert(DbTableName::MEMBERSHIP, $aData);
    }

    /**
     * Delete a membership group.
     *
     * @param int $iGroupId
     *
     * @return void
     */
    public function deleteMembership($iGroupId)
    {
        $this->orm->delete(DbTableName::MEMBERSHIP, 'groupId', $iGroupId);
    }

    /**
     * Count active accounts by plan, even if the plan is closed to new signups.
     *
     * @return list<object>
     */
    public function getUpcomingExpiries(bool $bMatchPayments = false): array
    {
        return $this->fetchUpcomingExpiries($bMatchPayments);
    }

    /** @return list<object> */
    public function getExpiringMembers(int $iGroupId, int $iOffset, int $iLimit, bool $bMatchPayments): array
    {
        return $this->fetchUpcomingExpiries($bMatchPayments, $iGroupId, $iOffset, $iLimit);
    }

    public function createPayPalCheckout(
        string $sCheckoutReference,
        int $iProfileId,
        int $iMembershipId,
        string $sMembershipAmount,
        string $sExpectedAmount,
        string $sCurrency,
        string $sMerchantAccount,
        bool $bSandbox,
        string $sCreatedAt
    ): bool {
        $this->deleteExpiredPayPalCheckouts();

        $rStmt = Db::getInstance()->prepare(
            'INSERT INTO' . Db::prefix(DbTableName::PAYMENT_TRANSACTION) .
            '(checkout_reference_hash, provider, profile_id, membership_id, membership_amount,
                expected_amount, expected_currency, merchant_account, sandbox, status, created_at)
            VALUES (:checkoutReferenceHash, :provider, :profileId, :membershipId, :membershipAmount,
                :expectedAmount, :expectedCurrency, :merchantAccount, :sandbox, :status, :createdAt)'
        );
        $rStmt->bindValue(':checkoutReferenceHash', hash('sha256', $sCheckoutReference), \PDO::PARAM_STR);
        $rStmt->bindValue(':provider', self::PAYPAL_PROVIDER, \PDO::PARAM_STR);
        $rStmt->bindValue(':profileId', $iProfileId, \PDO::PARAM_INT);
        $rStmt->bindValue(':membershipId', $iMembershipId, \PDO::PARAM_INT);
        $rStmt->bindValue(':membershipAmount', $sMembershipAmount, \PDO::PARAM_STR);
        $rStmt->bindValue(':expectedAmount', $sExpectedAmount, \PDO::PARAM_STR);
        $rStmt->bindValue(':expectedCurrency', strtoupper($sCurrency), \PDO::PARAM_STR);
        $rStmt->bindValue(':merchantAccount', $sMerchantAccount, \PDO::PARAM_STR);
        $rStmt->bindValue(':sandbox', (int)$bSandbox, \PDO::PARAM_INT);
        $rStmt->bindValue(':status', 'pending', \PDO::PARAM_STR);
        $rStmt->bindValue(':createdAt', $sCreatedAt, \PDO::PARAM_STR);
        $bCreated = $rStmt->execute();
        Db::free($rStmt);

        return $bCreated;
    }

    /**
     * Group live checkout attempts by currency and count each paying profile once per currency.
     * A previous payment can be in any currency, but must have completed before the window.
     *
     * @return list<object>
     */
    public function getPayPalActivity(string $sStart, string $sEnd): array
    {
        $sTable = Db::prefix(DbTableName::PAYMENT_TRANSACTION);
        $rStmt = Db::getInstance()->prepare(
            "SELECT c.expected_currency AS currency, COUNT(*) AS attempts,
                SUM(CASE WHEN c.status = 'completed' THEN 1 ELSE 0 END) AS confirmed,
                SUM(CASE WHEN c.status = 'pending' THEN 1 ELSE 0 END) AS pending,
                SUM(CASE WHEN c.status = 'completed' THEN c.expected_amount ELSE 0 END) AS gross,
                COUNT(DISTINCT CASE WHEN c.status = 'completed' THEN c.profile_id END) AS payers,
                COUNT(DISTINCT CASE WHEN c.status = 'completed' AND EXISTS (
                    SELECT 1 FROM{$sTable}AS earlier
                    WHERE earlier.profile_id = c.profile_id AND earlier.provider = c.provider
                        AND earlier.sandbox = 0 AND earlier.status = 'completed' AND earlier.completed_at < :historyStart
                ) THEN c.profile_id END) AS returning_payers
            FROM{$sTable}AS c
            WHERE c.provider = :provider AND c.sandbox = 0
                AND c.status IN ('pending', 'completed')
                AND c.created_at >= :start AND c.created_at < :end
            GROUP BY c.expected_currency ORDER BY c.expected_currency"
        );
        $rStmt->execute([
            'provider' => self::PAYPAL_PROVIDER,
            'start' => $sStart,
            'end' => $sEnd,
            'historyStart' => $sStart
        ]);
        $aRows = $rStmt->fetchAll(\PDO::FETCH_OBJ);
        Db::free($rStmt);

        return $aRows;
    }

    /**
     * Compare the last two complete calendar months by confirmation, regardless of checkout start.
     * One subtotal per member and currency keeps extra purchases in gross without counting a payer twice.
     *
     * @return array{earlier: string, later: string, rows: list<object>}
     */
    public function getMonthlyPayPalActivity(\DateTimeImmutable $oToday): array
    {
        $oEnd = $oToday->modify('first day of this month midnight');
        $oLater = $oEnd->modify('-1 month');
        $oEarlier = $oEnd->modify('-2 months');
        $sTable = Db::prefix(DbTableName::PAYMENT_TRANSACTION);
        $rStmt = Db::getInstance()->prepare(
            "SELECT currency, COUNT(earlier_total) AS earlier_payers, COUNT(later_total) AS later_payers,
                COALESCE(SUM(earlier_total), 0) AS earlier_gross, COALESCE(SUM(later_total), 0) AS later_gross,
                COUNT(CASE WHEN first_payment >= :firstMonth THEN earlier_total END) AS earlier_first_payers,
                COUNT(CASE WHEN first_payment >= :secondMonth THEN later_total END) AS later_first_payers,
                COUNT(CASE WHEN earlier_total IS NOT NULL THEN later_total END) AS both_payers,
                COALESCE(SUM(CASE WHEN earlier_total IS NOT NULL THEN later_total END), 0) AS repeat_gross
            FROM (
                SELECT c.expected_currency AS currency, c.profile_id,
                    (
                        SELECT MIN(history.completed_at) FROM{$sTable}AS history
                        WHERE history.profile_id = c.profile_id AND history.provider = c.provider
                            AND history.sandbox = 0 AND history.status = 'completed'
                    ) AS first_payment,
                    SUM(CASE WHEN completed_at < :earlierEnd THEN expected_amount END) AS earlier_total,
                    SUM(CASE WHEN completed_at >= :laterStart THEN expected_amount END) AS later_total
                FROM{$sTable}AS c
                WHERE provider = :provider AND sandbox = 0 AND status = 'completed'
                    AND completed_at >= :start AND completed_at < :end
                GROUP BY c.expected_currency, c.profile_id, c.provider
            ) AS monthly_payments
            GROUP BY currency ORDER BY currency"
        );
        $rStmt->execute([
            'provider' => self::PAYPAL_PROVIDER,
            'firstMonth' => $oEarlier->format('Y-m-d'),
            'secondMonth' => $oLater->format('Y-m-d'),
            'start' => $oEarlier->format('Y-m-d'),
            'earlierEnd' => $oLater->format('Y-m-d'),
            'laterStart' => $oLater->format('Y-m-d'),
            'end' => $oEnd->format('Y-m-d')
        ]);
        $aRows = $rStmt->fetchAll(\PDO::FETCH_OBJ);
        Db::free($rStmt);

        return [
            'earlier' => $oEarlier->format('Y-m'),
            'later' => $oLater->format('Y-m'),
            'rows' => $aRows
        ];
    }

    /**
     * Allow every signup seven full days before comparing the two preceding weeks.
     * Only aggregate counts leave the database. A second payment cannot add another member.
     *
     * @return array{0: object, 1: object}
     */
    public function getFirstWeekPayPalActivity(\DateTimeImmutable $oToday): array
    {
        $sEarlier = $oToday->modify('-21 days')->format('Y-m-d');
        $sLater = $oToday->modify('-14 days')->format('Y-m-d');
        $sMembers = Db::prefix(DbTableName::MEMBER);
        $sPayments = Db::prefix(DbTableName::PAYMENT_TRANSACTION);
        $rStmt = Db::getInstance()->prepare(
            "SELECT CASE WHEN m.joinDate < :split THEN :earlier ELSE :later END AS week_start,
                COUNT(DISTINCT m.profileId) AS signups, COUNT(DISTINCT p.profile_id) AS payers
            FROM{$sMembers}AS m
            LEFT JOIN{$sPayments}AS p ON p.profile_id = m.profileId
                AND p.provider = :provider AND p.sandbox = 0 AND p.status = 'completed'
                AND p.created_at >= m.joinDate AND p.completed_at >= p.created_at
                AND p.completed_at < DATE_ADD(m.joinDate, INTERVAL 7 DAY)
            WHERE m.profileId <> :ghost AND m.joinDate >= :start AND m.joinDate < :end
            GROUP BY week_start"
        );
        $rStmt->execute([
            'split' => $sLater,
            'earlier' => $sEarlier,
            'later' => $sLater,
            'provider' => self::PAYPAL_PROVIDER,
            'ghost' => PH7_GHOST_ID,
            'start' => $sEarlier,
            'end' => $oToday->modify('-7 days')->format('Y-m-d')
        ]);
        $aByWeek = array_column($rStmt->fetchAll(\PDO::FETCH_OBJ), null, 'week_start');
        Db::free($rStmt);

        // GROUP BY omits weeks without registrations. Keep both dates in chronological order.
        $aWeeks = [];
        foreach ([$sEarlier, $sLater] as $sStart) {
            $aWeeks[] = $aByWeek[$sStart] ?? (object)['week_start' => $sStart, 'signups' => 0, 'payers' => 0];
        }

        return $aWeeks;
    }

    public function getPayPalCheckout(string $sCheckoutReference): ?\stdClass
    {
        $rStmt = Db::getInstance()->prepare(
            'SELECT * FROM' . Db::prefix(DbTableName::PAYMENT_TRANSACTION) .
            'WHERE checkout_reference_hash = :checkoutReferenceHash AND provider = :provider LIMIT 1'
        );
        $rStmt->bindValue(':checkoutReferenceHash', hash('sha256', $sCheckoutReference), \PDO::PARAM_STR);
        $rStmt->bindValue(':provider', self::PAYPAL_PROVIDER, \PDO::PARAM_STR);
        $rStmt->execute();
        $mCheckout = $rStmt->fetch(\PDO::FETCH_OBJ);
        Db::free($rStmt);

        return $mCheckout instanceof \stdClass ? $mCheckout : null;
    }

    public function completePayPalCheckout(
        string $sCheckoutReference,
        string $sProviderTransactionId,
        string $sCompletedAt
    ): int {
        $oDb = Db::getInstance();
        $bTransactionStarted = false;

        try {
            $oDb->beginTransaction();
            $bTransactionStarted = true;

            $oCheckout = $this->getLockedPayPalCheckout($sCheckoutReference);
            if ($oCheckout === null) {
                $oDb->rollBack();

                return self::PAYMENT_REJECTED;
            }

            if ($oCheckout->status === 'completed') {
                $bSameTransaction = is_string($oCheckout->provider_transaction_id)
                    && hash_equals($oCheckout->provider_transaction_id, $sProviderTransactionId);
                $oDb->commit();

                return $bSameTransaction
                    ? self::PAYMENT_ALREADY_COMPLETED
                    : self::PAYMENT_REJECTED;
            }

            if ($oCheckout->status !== 'pending' || $this->isProviderTransactionRecorded($sProviderTransactionId)) {
                $oDb->rollBack();

                return self::PAYMENT_REJECTED;
            }

            if (!$this->doesMemberExistForUpdate((int)$oCheckout->profile_id)) {
                $oDb->rollBack();

                return self::PAYMENT_REJECTED;
            }

            $this->updateMemberFromCheckout($oCheckout, $sCompletedAt);
            $this->markCheckoutCompleted(
                (int)$oCheckout->payment_transaction_id,
                $sProviderTransactionId,
                $sCompletedAt
            );

            $oDb->commit();

            return self::PAYMENT_COMPLETED;
        } catch (\Throwable $oException) {
            if ($bTransactionStarted) {
                try {
                    $oDb->rollBack();
                } catch (\Throwable) {
                    // Preserve the original database exception.
                }
            }

            throw $oException;
        }
    }

    /** Keep the plan total and its review page on the same seven-day window and payment rules. */
    private function fetchUpcomingExpiries(
        bool $bMatchPayments,
        ?int $iGroupId = null,
        int $iOffset = 0,
        int $iLimit = 0
    ): array {
        $aParams = [
            'visitorGroup' => self::VISITOR_GROUP,
            'pendingGroup' => self::PENDING_GROUP,
            'currentTime' => $this->sCurrentDate,
            'start' => $this->sCurrentDate,
            'windowStart' => $this->sCurrentDate
        ];
        $sPayment = '';
        if ($bMatchPayments) {
            // Checkout writes both timestamps together. Duplicate receipts still mean one account.
            $sPayment = 'EXISTS (
                SELECT 1 FROM' . Db::prefix(DbTableName::PAYMENT_TRANSACTION) . "AS p
                WHERE p.profile_id = m.profileId AND p.membership_id = m.groupId
                    AND p.completed_at = m.membershipDate
                    AND p.provider = :provider AND p.sandbox = 0 AND p.status = 'completed'
            )";
            $aParams['provider'] = self::PAYPAL_PROVIDER;
        }

        if ($iGroupId === null) {
            $sFields = 'g.groupId, g.name, COUNT(*) AS total';
            if ($bMatchPayments) {
                $sFields .= ', SUM(' . $sPayment . ') AS matched';
            }
            $sOrder = ' GROUP BY g.groupId, g.name ORDER BY g.name, g.groupId';
        } else {
            $sFields = 'm.profileId, m.username, DATE_ADD(m.membershipDate, INTERVAL g.expirationDays DAY) AS ends_at';
            if ($bMatchPayments) {
                $sFields .= ', ' . $sPayment . ' AS matched';
            }
            $aParams['groupId'] = $iGroupId;
            $sOrder = ' AND m.groupId = :groupId ORDER BY ends_at, m.profileId LIMIT ' . $iLimit . ' OFFSET ' . $iOffset;
        }

        $rStmt = Db::getInstance()->prepare(
            'SELECT ' . $sFields . ' FROM' . Db::prefix(DbTableName::MEMBER) . 'AS m
            INNER JOIN' . Db::prefix(DbTableName::MEMBERSHIP) . 'AS g USING(groupId)
            WHERE m.active = 1 AND m.ban = 0 AND g.expirationDays > 0
                AND m.groupId NOT IN (:visitorGroup, :pendingGroup)
                AND m.membershipDate <= :currentTime
                AND DATE_ADD(m.membershipDate, INTERVAL g.expirationDays DAY)
                    BETWEEN :start AND DATE_ADD(:windowStart, INTERVAL 7 DAY) ' . $sOrder
        );
        $rStmt->execute($aParams);
        $aRows = $rStmt->fetchAll(\PDO::FETCH_OBJ);
        Db::free($rStmt);

        return $aRows;
    }

    private function deleteExpiredPayPalCheckouts(): void
    {
        $rStmt = Db::getInstance()->prepare(
            'DELETE FROM' . Db::prefix(DbTableName::PAYMENT_TRANSACTION) .
            'WHERE provider = :provider AND status = :status
                AND created_at < NOW() - INTERVAL :retentionDays DAY'
        );
        $rStmt->bindValue(':provider', self::PAYPAL_PROVIDER, \PDO::PARAM_STR);
        $rStmt->bindValue(':status', 'pending', \PDO::PARAM_STR);
        $rStmt->bindValue(':retentionDays', self::PENDING_CHECKOUT_RETENTION_DAYS, \PDO::PARAM_INT);
        $rStmt->execute();
        Db::free($rStmt);
    }

    private function getLockedPayPalCheckout(string $sCheckoutReference): ?\stdClass
    {
        $rStmt = Db::getInstance()->prepare(
            'SELECT * FROM' . Db::prefix(DbTableName::PAYMENT_TRANSACTION) .
            'WHERE checkout_reference_hash = :checkoutReferenceHash AND provider = :provider LIMIT 1 FOR UPDATE'
        );
        $rStmt->bindValue(':checkoutReferenceHash', hash('sha256', $sCheckoutReference), \PDO::PARAM_STR);
        $rStmt->bindValue(':provider', self::PAYPAL_PROVIDER, \PDO::PARAM_STR);
        $rStmt->execute();
        $mCheckout = $rStmt->fetch(\PDO::FETCH_OBJ);
        Db::free($rStmt);

        return $mCheckout instanceof \stdClass ? $mCheckout : null;
    }

    private function isProviderTransactionRecorded(string $sProviderTransactionId): bool
    {
        $rStmt = Db::getInstance()->prepare(
            'SELECT payment_transaction_id FROM' . Db::prefix(DbTableName::PAYMENT_TRANSACTION) .
            'WHERE provider = :provider AND provider_transaction_id = :providerTransactionId LIMIT 1 FOR UPDATE'
        );
        $rStmt->bindValue(':provider', self::PAYPAL_PROVIDER, \PDO::PARAM_STR);
        $rStmt->bindValue(':providerTransactionId', $sProviderTransactionId, \PDO::PARAM_STR);
        $rStmt->execute();
        $bRecorded = $rStmt->fetchColumn() !== false;
        Db::free($rStmt);

        return $bRecorded;
    }

    private function doesMemberExistForUpdate(int $iProfileId): bool
    {
        $rStmt = Db::getInstance()->prepare(
            'SELECT profileId FROM' . Db::prefix(DbTableName::MEMBER) .
            'WHERE profileId = :profileId LIMIT 1 FOR UPDATE'
        );
        $rStmt->bindValue(':profileId', $iProfileId, \PDO::PARAM_INT);
        $rStmt->execute();
        $bExists = $rStmt->fetchColumn() !== false;
        Db::free($rStmt);

        return $bExists;
    }

    private function updateMemberFromCheckout(\stdClass $oCheckout, string $sCompletedAt): void
    {
        $rStmt = Db::getInstance()->prepare(
            'UPDATE' . Db::prefix(DbTableName::MEMBER) .
            'SET groupId = :membershipId, membershipDate = :completedAt WHERE profileId = :profileId LIMIT 1'
        );
        $rStmt->bindValue(':membershipId', (int)$oCheckout->membership_id, \PDO::PARAM_INT);
        $rStmt->bindValue(':completedAt', $sCompletedAt, \PDO::PARAM_STR);
        $rStmt->bindValue(':profileId', (int)$oCheckout->profile_id, \PDO::PARAM_INT);
        $rStmt->execute();
        Db::free($rStmt);
    }

    private function markCheckoutCompleted(
        int $iPaymentTransactionId,
        string $sProviderTransactionId,
        string $sCompletedAt
    ): void {
        $rStmt = Db::getInstance()->prepare(
            'UPDATE' . Db::prefix(DbTableName::PAYMENT_TRANSACTION) .
            'SET provider_transaction_id = :providerTransactionId, status = :status, completed_at = :completedAt
            WHERE payment_transaction_id = :paymentTransactionId AND status = :pendingStatus LIMIT 1'
        );
        $rStmt->bindValue(':providerTransactionId', $sProviderTransactionId, \PDO::PARAM_STR);
        $rStmt->bindValue(':status', 'completed', \PDO::PARAM_STR);
        $rStmt->bindValue(':completedAt', $sCompletedAt, \PDO::PARAM_STR);
        $rStmt->bindValue(':paymentTransactionId', $iPaymentTransactionId, \PDO::PARAM_INT);
        $rStmt->bindValue(':pendingStatus', 'pending', \PDO::PARAM_STR);
        $rStmt->execute();
        if ($rStmt->rowCount() !== 1) {
            Db::free($rStmt);
            throw new \RuntimeException('The payment checkout could not be completed atomically.');
        }
        Db::free($rStmt);
    }
}
