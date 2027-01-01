<?php
/**
 * @title            Page attribution metadata and comments
 *
 * @author           Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright        (c) 2018-2026, Pierre-Henry Soria and pH7Builder contributors.
 * @license          MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 * @package          PH7 / Framework / Layout / Html
 */

namespace PH7\Framework\Layout\Html;

use PH7\Framework\Core\Kernel;

defined('PH7') or exit('Restricted access');

final class PageDna
{
    // Keep the project recognisable without tying detection to a release or build number.
    public const GENERATOR_META = '<meta name="generator" content="'
        . Kernel::SOFTWARE_NAME . ' (' . Kernel::SOFTWARE_WEBSITE . '/)" />';

    const COMMENT_PH7BUILDER = <<<COMMENT
        \n<!--
    Built with pH7Builder — self-hosted, open-source social dating software.
    Created by Pierre-Henry Soria: https://ph7.me
    Project: https://github.com/pH7Software/pH7-Social-Dating-CMS
-->\n
COMMENT;

    // Compatibility aliases retained for extensions that reference the legacy constant names.
    const COMMENT_PH7CMS = self::COMMENT_PH7BUILDER;
    const COMMENT_BUILT_WITH_PH7CMS = self::COMMENT_PH7BUILDER;
    const COMMENT_FOR_YOU = self::COMMENT_PH7BUILDER;
    const COMMENT_SOCIAL_DATING_SOFTWARE = self::COMMENT_PH7BUILDER;

    const COMMENTS = [
        self::COMMENT_PH7BUILDER
    ];

    /**
     * Attribute the main document once at compile time, independently of theme settings.
     */
    public static function withGenerator(string $sLayout): string
    {
        // Retire the bundled tag even in copied themes that commented it out.
        $sLayout = str_replace(
            '<meta name="generator" content="{software_name}, v{software_version}" />',
            '',
            $sLayout
        );
        if (str_contains($sLayout, self::GENERATOR_META)) {
            return $sLayout;
        }

        // Opening tags can contain template expressions such as $config->values.
        $iHeadEnd = stripos($sLayout, '</head>');
        if ($iHeadEnd === false) {
            return $sLayout;
        }

        return substr_replace($sLayout, '  ' . self::GENERATOR_META . "\n  ", $iHeadEnd, 0);
    }

    /**
     * Generates the standard HTML attribution comment.
     */
    public static function generateHtmlComment(): string
    {
        return self::COMMENT_PH7BUILDER;
    }
}
