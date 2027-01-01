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
    private const GENERATOR_TEMPLATE = '{software_generator}';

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
     * Identify the release family without publishing the patch or build number.
     */
    public static function generatorMeta(): string
    {
        return sprintf(
            '<meta name="generator" content="%s %s (%s/)" />',
            Kernel::SOFTWARE_NAME,
            explode('.', Kernel::SOFTWARE_VERSION, 2)[0],
            Kernel::SOFTWARE_WEBSITE
        );
    }

    /**
     * Attribute the main document once at compile time, independently of theme settings.
     */
    public static function withGenerator(string $sLayout): string
    {
        // Reinsert the tag in the head even if a copied layout commented it out.
        $sTag = '  ' . self::GENERATOR_TEMPLATE . "\n  ";
        $sLayout = str_replace(
            [
                '<meta name="generator" content="{software_name}, v{software_version}" />',
                '<meta name="generator" content="{software_name} ({software_url}/)" />',
                $sTag,
                self::GENERATOR_TEMPLATE,
            ],
            '',
            $sLayout
        );

        // Opening tags can contain template expressions such as $config->values.
        $iHeadEnd = stripos($sLayout, '</head>');
        if ($iHeadEnd === false) {
            return $sLayout;
        }

        return substr_replace($sLayout, $sTag, $iHeadEnd, 0);
    }

    /**
     * Generates the standard HTML attribution comment.
     */
    public static function generateHtmlComment(): string
    {
        return self::COMMENT_PH7BUILDER;
    }
}
