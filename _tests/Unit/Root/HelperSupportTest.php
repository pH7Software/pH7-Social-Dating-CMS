<?php

/**
 * @author Pierre-Henry Soria <hello@ph7builder.com>
 * @license MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 */

declare(strict_types=1);

namespace PH7\Test\Unit\Root;

use PH7\Framework\Layout\Tpl\Engine\PH7Tpl\Syntax\Curly;
use PH7\Framework\Registry\Registry;
use PH7\Framework\Translate\Lang;
use PHPUnit\Framework\TestCase;

final class HelperSupportTest extends TestCase
{
    public function testSupportActionsOfferMarketplaceAndVoluntaryPayPalContribution(): void
    {
        new Lang();
        Registry::getInstance()->lang = [];
        $sPath = PH7_PATH_SYS_MOD . 'ph7cms-helper/views/base/tpl/main/';
        $sTemplate = '';
        foreach (['buyer_help.inc.tpl', 'module_options.inc.tpl', 'donation_form.inc.tpl'] as $sFile) {
            $sPartial = file_get_contents($sPath . $sFile);
            self::assertIsString($sPartial);
            $sTemplate .= $sPartial;
        }
        $oSyntax = new Curly();
        $oSyntax->setCode($sTemplate);
        $oSyntax->parse();

        // The layout normally supplies this variable before rendering the module.
        $software_version = '20.3.0';
        ob_start();
        try {
            eval('namespace PH7; ?>' . $oSyntax->getParsedCode());
            $sHtml = (string)ob_get_contents();
        } finally {
            ob_end_clean();
        }

        self::assertStringContainsString('pH7Builder ' . $software_version, $sHtml);
        self::assertStringContainsString('PHP ' . PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION, $sHtml);
        $oDocument = new \DOMDocument();
        $oDocument->loadHTML($sHtml);
        $oXPath = new \DOMXPath($oDocument);
        self::assertSame(1, $oXPath->query('//a[@href="https://ph7builder.com/marketplace/#check-compatibility" and @rel="noopener noreferrer"]')->length);
        self::assertSame(1, $oXPath->query('//a[@href="https://ph7builder.com/marketplace/community-events-mini/#event-preview" and @rel="noopener noreferrer"]')->length);
        self::assertSame(1, $oXPath->query('//a[@href="https://ph7builder.com/marketplace/recover/"]')->length);
        self::assertSame(1, $oXPath->query('//a[@href="https://ph7builder.com/marketplace/support/"]')->length);
        self::assertSame(1, $oXPath->query('//form[@action="https://www.paypal.com/cgi-bin/webscr" and @method="post"]')->length);
        self::assertSame('hi@pierrehenry.dev', $oXPath->evaluate('string(//form/input[@name="business"]/@value)'));
        self::assertSame('_donations', $oXPath->evaluate('string(//form/input[@name="cmd"]/@value)'));
        self::assertSame('USD', $oXPath->evaluate('string(//form/input[@name="currency_code"]/@value)'));
        self::assertSame(0, $oXPath->query('//form/input[@name="amount" or @name="return"]')->length);
    }
}
