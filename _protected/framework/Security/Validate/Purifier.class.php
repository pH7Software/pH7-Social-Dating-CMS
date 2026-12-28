<?php

/**
 * @title            Rich text sanitiser
 *
 * @author           Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright        (c) 2013-2019, Pierre-Henry Soria. All Rights Reserved.
 * @license          MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 */

namespace PH7\Framework\Security\Validate;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

defined('PH7') or exit('Restricted access');

class Purifier extends Xss
{
    private const MAX_INPUT_BYTES = 1_048_576;

    private static ?HtmlSanitizer $oSharedPurifier = null;

    private readonly HtmlSanitizer $oPurifier;

    public function __construct()
    {
        $this->oPurifier = self::$oSharedPurifier ??= new HtmlSanitizer(
            (new HtmlSanitizerConfig())
                ->withMaxInputLength(self::MAX_INPUT_BYTES)
                ->allowSafeElements()
                ->allowLinkSchemes(['http', 'https', 'mailto'])
                ->allowMediaSchemes(['http', 'https'])
                ->allowRelativeLinks()
                ->allowRelativeMedias()
                ->dropAttribute('style', '*')
                ->dropAttribute('id', '*')
                ->dropElement('iframe')
        );
    }

    /**
     * Clean a string against XSS vulnerabilities.
     *
     * @param string|array $mStr value to clean
     *
     * @return string|array value cleaned
     */
    public function xssClean($mStr)
    {
        return is_array($mStr) ? $this->arrayClean($mStr) : $this->clean($mStr);
    }

    protected function clean($sValue)
    {
        $sHtml = (string)$sValue;

        // The parser silently truncates at its limit. Never save part of an article.
        if (strlen($sHtml) > self::MAX_INPUT_BYTES) {
            throw new \LengthException('Rich text cannot exceed 1 MiB.');
        }

        return $this->oPurifier->sanitize($sHtml);
    }
}
