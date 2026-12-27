<?php
/**
 * @title          Admin Controller
 *
 * @author         Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright      (c) 2012-2019, Pierre-Henry Soria. All Rights Reserved.
 * @license        MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 * @package        PH7 / App / System / Module / Payment / Controller
 */

namespace PH7;

use PDOException;
use PH7\Framework\Cache\Cache;
use PH7\Framework\Layout\Html\Design;
use PH7\Framework\Mvc\Router\Uri;
use PH7\Framework\Navigation\Page;
use PH7\Framework\Url\Header;

class AdminController extends MainController
{
    public function index()
    {
        $this->sTitle = t('Administration of Payment System');
        $this->view->page_title = $this->sTitle;
        $this->view->h2_title = $this->sTitle;
        $this->output();
    }

    public function config()
    {
        $this->sTitle = t('Configure Payment Gateways');
        $this->view->page_title = $this->sTitle;
        $this->view->h2_title = $this->sTitle;
        $this->output();
    }

    public function membershipList()
    {
        $oMembership = $this->oPayModel->getMemberships();

        if (empty($oMembership)) {
            $this->displayPageNotFound(t('No membership found!'));
        } else {
            $this->sTitle = t('Memberships List');
            $this->view->page_title = $this->sTitle;
            $this->view->h2_title = $this->sTitle;
            $this->view->memberships = $oMembership;
            $this->addCheckoutActivity();
            $this->addExpiryReview();
            $this->output();
        }
    }

    private function addExpiryReview(): void
    {
        $bHistory = $this->view->checkout_available;
        $aPlans = $this->oPayModel->getUpcomingExpiries($bHistory);
        $this->view->upcoming_expiries = $aPlans;
        $sPlan = $this->httpRequest->get('expiry_plan');
        if ($sPlan === '') {
            return;
        }

        foreach ($aPlans as $oPlan) {
            if ((string)$oPlan->groupId !== $sPlan) {
                continue;
            }

            $oPage = new Page();
            $this->view->total_pages = $oPage->getTotalPages((int)$oPlan->total);
            $this->view->current_page = $oPage->getCurrentPage();
            $this->view->expiry_plan = $oPlan;
            $this->view->expiring_members = $this->oPayModel->getExpiringMembers(
                (int)$oPlan->groupId,
                $oPage->getFirstItem(),
                $oPage->getNbItemsPerPage(),
                $bHistory
            );

            break;
        }
    }

    private function addCheckoutActivity(): void
    {
        $sNow = $this->dateTime->get()->dateTime(UserCoreModel::DATETIME_FORMAT);
        $oEnd = new \DateTimeImmutable($sNow);
        $this->view->checkout_days = null;
        $this->view->checkout_available = true;
        $this->view->checkout_activity = [];
        $this->view->signup_weeks = [];

        try {
            if ($this->httpRequest->get('period') === 'months') {
                $this->view->checkout_months = $this->oPayModel->getMonthlyPayPalActivity($oEnd);

                return;
            }

            $iDays = $this->httpRequest->get('days') === '30' ? 30 : 7;
            $this->view->checkout_days = $iDays;
            $oStart = $oEnd->modify("-$iDays days");
            $this->view->checkout_activity = $this->oPayModel->getPayPalActivity(
                $oStart->format(UserCoreModel::DATETIME_FORMAT),
                $sNow
            );
            if ($iDays === 30) {
                $this->view->signup_weeks = $this->oPayModel->getFirstWeekPayPalActivity($oEnd);
            }
        } catch (PDOException) {
            // Keep plan management usable on installations missing the transaction table.
            $this->view->checkout_available = false;
        }
    }

    public function addMembership()
    {
        $this->sTitle = t('Add Membership');
        $this->view->page_title = $this->sTitle;
        $this->view->h2_title = $this->sTitle;
        $this->output();
    }

    public function editMembership()
    {
        $this->sTitle = t('Update Membership');
        $this->view->page_title = $this->sTitle;
        $this->view->h2_title = $this->sTitle;
        $this->output();
    }

    public function deleteMembership()
    {
        $this->requireActionToken('payment', 'admin', 'deletemembership');

        $iMembershipId = $this->httpRequest->post('id', 'int');

        if (GroupId::undeletable($iMembershipId)) {
            echo t('You cannot delete the default membership group.');
            exit;
        }

        $bHasError = false;
        $sMsg = t('The Membership has been removed!');

        try {
            $this->oPayModel->deleteMembership($iMembershipId);
        } catch (PDOException $oE) {
            $bHasError = true;
            $sMsg = t('This one cannot be deleted.');
        }

        $this->clearCache();
        Header::redirect(
            Uri::get('payment', 'admin', 'membershiplist'),
            $sMsg,
            ($bHasError ? Design::ERROR_TYPE : Design::SUCCESS_TYPE)
        );
    }

    /**
     * Clean UserCoreModel cache.
     *
     * @return void
     */
    private function clearCache()
    {
        (new Cache)->start(
            UserCoreModel::CACHE_GROUP,
            null,
            null
        )->clear();
    }
}
