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
        $sTemplate = file_get_contents(PH7_PATH_SYS_MOD . 'ph7cms-helper/views/base/tpl/main/support_actions.inc.tpl');
        self::assertIsString($sTemplate);
        $oSyntax = new Curly();
        $oSyntax->setCode($sTemplate);
        $oSyntax->parse();

        ob_start();
        try {
            eval('namespace PH7; ?>' . $oSyntax->getParsedCode());
            $sHtml = (string)ob_get_contents();
        } finally {
            ob_end_clean();
        }

        $oDocument = new \DOMDocument();
        $oDocument->loadHTML($sHtml);
        $oXPath = new \DOMXPath($oDocument);
        self::assertSame(1, $oXPath->query('//a[@href="https://ph7builder.com/marketplace/"]')->length);
        self::assertSame(1, $oXPath->query('//form[@action="https://www.paypal.com/cgi-bin/webscr" and @method="post"]')->length);
        self::assertSame('hi@pierrehenry.dev', $oXPath->evaluate('string(//form/input[@name="business"]/@value)'));
        self::assertSame('_donations', $oXPath->evaluate('string(//form/input[@name="cmd"]/@value)'));
        self::assertSame('USD', $oXPath->evaluate('string(//form/input[@name="currency_code"]/@value)'));
        self::assertSame(0, $oXPath->query('//form/input[@name="amount" or @name="return"]')->length);
    }
}
