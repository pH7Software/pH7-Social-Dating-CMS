<?php

/**
 * @author         Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright      (c) 2026, Pierre-Henry Soria and pH7Builder contributors.
 * @license        MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 * @package        PH7 / Test / Unit / App / System / Module / Payment
 */

declare(strict_types=1);

namespace PH7\Test\Unit\App\System\Module\Payment;

use PHPUnit\Framework\TestCase;

final class PayPalCheckoutWiringTest extends TestCase
{
    public function testCheckoutUsesPersistentNotificationAndResultEndpoints(): void
    {
        $sDesign = $this->readRepositoryFile(
            'payment/inc/class/design/PaymentDesign.php'
        );
        $sTemplate = $this->readRepositoryFile(
            'payment/views/base/tpl/main/pay.tpl'
        );

        self::assertStringContainsString(
            "->param('notify_url', Uri::get('payment', 'main', 'notify', 'paypal'))",
            $sDesign
        );
        self::assertStringContainsString("Uri::get('payment', 'main', 'result', 'paypal')", $sDesign);
        self::assertStringContainsString('buttonPayPal($membership, $paypal_checkout_reference)', $sTemplate);
        self::assertStringNotContainsString('buttonPayPal($membership, $checkout_token)', $sTemplate);
    }

    public function testPublicCatalogueAndPayPalNotificationBypassMemberAuthentication(): void
    {
        $sPermission = $this->readRepositoryFile(
            'payment/config/Permission.php'
        );

        self::assertStringContainsString(
            "['index', 'membership', 'notify']",
            $sPermission
        );
        self::assertStringContainsString('&& !$bPublicMainAction', $sPermission);
        self::assertStringNotContainsString("['index', 'membership', 'pay', 'notify']", $sPermission);
        self::assertStringNotContainsString("registry->action === 'result'", $sPermission);
    }

    public function testPublicThemesExposeMembershipPlansAndGuestCheckoutStartsWithSignup(): void
    {
        $sMembershipTemplate = $this->readRepositoryFile(
            'payment/views/base/tpl/main/membership.tpl'
        );
        $sBaseMenu = $this->readRepositoryRootFile(
            'templates/themes/base/tpl/top_menu.inc.tpl'
        );
        $sPremiumMenu = $this->readRepositoryRootFile(
            'templates/themes/premium/tpl/top_menu.inc.tpl'
        );
        $sController = $this->readRepositoryRootFile(
            '_protected/framework/Mvc/Controller/Controller.class.php'
        );

        foreach ([$sBaseMenu, $sPremiumMenu] as $sMenu) {
            self::assertStringContainsString('{if $is_payment_enabled}', $sMenu);
            self::assertStringContainsString(
                '$design->url(\'payment\', \'main\', \'membership\')',
                $sMenu
            );
        }

        self::assertStringContainsString(
            "'is_payment_enabled' => SysMod::isEnabled('payment')",
            $sController
        );
        self::assertStringContainsString('{if $is_user_auth}', $sMembershipTemplate);
        self::assertStringContainsString(
            '$design->url(\'user\', \'signup\', \'step1\')',
            $sMembershipTemplate
        );
    }

    public function testControllerUsesThePersistentIdempotentPayPalFlow(): void
    {
        $sController = $this->readRepositoryFile(
            'payment/controllers/MainController.php'
        );

        self::assertStringContainsString('createPayPalCheckout(', $sController);
        self::assertStringContainsString('getPayPalCheckout(', $sController);
        self::assertStringContainsString('isValidPayPalNotification(', $sController);
        self::assertStringContainsString('completePayPalCheckout(', $sController);
        self::assertStringNotContainsString('private function paypalHandler', $sController);
        self::assertStringNotContainsString('case self::PAYPAL_GATEWAY_NAME:', $sController);
    }

    public function testResultVerifiesOwnershipBeforeSynchronizingTheSession(): void
    {
        $sController = $this->readRepositoryFile(
            'payment/controllers/MainController.php'
        );
        $iResultStart = strpos($sController, 'public function result(): void');
        $iResultEnd = strpos($sController, 'public function info()', (int)$iResultStart);

        self::assertNotFalse($iResultStart);
        self::assertNotFalse($iResultEnd);

        $sResult = substr($sController, (int)$iResultStart, (int)$iResultEnd - (int)$iResultStart);
        $sOwnershipCheck = '(int)$oCheckout->profile_id === $this->iProfileId';
        $sSessionUpdate = '$this->updateUserGroupId((int)$oCheckout->membership_id);';
        $iOwnershipCheck = strpos($sResult, $sOwnershipCheck);
        $iSessionUpdate = strpos($sResult, $sSessionUpdate);

        self::assertStringContainsString('$oCheckout->status === \'completed\'', $sResult);
        self::assertNotFalse($iOwnershipCheck);
        self::assertNotFalse($iSessionUpdate);
        self::assertTrue((int)$iOwnershipCheck < (int)$iSessionUpdate);
    }

    public function testPaymentCompletionIsTransactionalAndLocksTheCheckout(): void
    {
        $sModel = $this->readRepositoryFile(
            'payment/models/PaymentModel.php'
        );

        self::assertStringContainsString('beginTransaction()', $sModel);
        self::assertStringContainsString('LIMIT 1 FOR UPDATE', $sModel);
        self::assertStringContainsString('isProviderTransactionRecorded(', $sModel);
        self::assertStringContainsString('$oCheckout->status === \'completed\'', $sModel);
        self::assertStringContainsString("WHERE payment_transaction_id = :paymentTransactionId AND status = :pendingStatus", $sModel);
        self::assertStringContainsString('commit()', $sModel);
        self::assertStringContainsString('rollBack()', $sModel);
    }

    private function readRepositoryFile(string $sPath): string
    {
        $sContents = file_get_contents(PH7_PATH_SYS_MOD . $sPath);

        self::assertIsString($sContents);

        return $sContents;
    }

    private function readRepositoryRootFile(string $sPath): string
    {
        $sContents = file_get_contents(dirname(PH7_PATH_PROTECTED) . PH7_DS . $sPath);

        self::assertIsString($sContents);

        return $sContents;
    }
}
