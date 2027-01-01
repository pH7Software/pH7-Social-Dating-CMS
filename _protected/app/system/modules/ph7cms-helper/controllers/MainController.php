<?php

/**
 * @author         Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright      (c) 2015-2022, Pierre-Henry Soria. All Rights Reserved.
 * @license        MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 */

declare(strict_types=1);

namespace PH7;

use PH7\Framework\Layout\Tpl\Engine\PH7Tpl\PH7Tpl;
use PH7\Framework\Module\Various as SysMod;
use PH7\Framework\Url\Header;

class MainController extends Controller
{
    private const VIEW_OPTIONS = [
        'donationbox',
        'upsetbox',
        'reviewbox',
        'githubbox',
        'stargithubbox',
        'forkgithubbox',
        'followgithubbox',
        'seemebox',
        'reviewboxrecall'
    ];

    public function support(): void
    {
        $this->setPageVisit();
        $this->design->addCss(PH7_STATIC . PH7_CSS, 'owner_tools.css');
        $this->view->setCaching(false);
        $this->view->page_title = t('Tools and support for site owners');
        $this->view->can_use_studio = AdminCore::isRootProfileId((int)$this->session->get('admin_id'));
        $this->view->is_payment_enabled = SysMod::isEnabled('payment');
        $this->output();
    }

    public function suggestionBox(): void
    {
        $this->setPageVisit();

        $this->view->page_title = t('Support pH7Builder');

        $sBoxType = $this->getSuggestionBox();
        $this->injectCssFile();
        $this->manualTplInclude($sBoxType . PH7Tpl::TEMPLATE_FILE_EXT);

        $this->output();
    }

    // Existing PayPal return URLs may still reach this route.
    public function donationValidator(?string $sHash = null): void
    {
        Header::redirect(PH7_ADMIN_MOD);
    }

    private function getSuggestionBox(): string
    {
        if ($this->httpRequest->getExists('box')
            && $this->doesViewExist($this->httpRequest->get('box'))
        ) {
            return $this->httpRequest->get('box');
        }

        return self::VIEW_OPTIONS[array_rand(self::VIEW_OPTIONS)];
    }

    private function injectCssFile(): void
    {
        $this->design->addCss(
            PH7_LAYOUT . PH7_SYS . PH7_MOD . $this->registry->module . PH7_SH . PH7_TPL . PH7_TPL_MOD_NAME . PH7_SH . PH7_CSS,
            ValidateSiteCore::SUGGESTION_BOX_CSS_FILENAME
        );
    }

    private function setPageVisit(): void
    {
        $this->session->set(ValidateSiteCore::SESS_IS_VISITED, 1);
    }

    private function doesViewExist(string $sViewName): bool
    {
        return in_array($sViewName, self::VIEW_OPTIONS, true);
    }
}
