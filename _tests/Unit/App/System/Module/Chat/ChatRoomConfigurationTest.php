<?php

/**
 * @author         Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright      (c) 2026, Pierre-Henry Soria and pH7Builder contributors.
 * @license        MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 * @package        PH7 / Test / Unit / App / System / Module / Chat
 */

declare(strict_types=1);

namespace PH7\Test\Unit\App\System\Module\Chat;

require_once PH7_PATH_SYS_MOD . 'chat/controllers/HomeController.php';

use PH7\HomeController;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

final class ChatRoomConfigurationTest extends TestCase
{
    public function testEmptyAndRetiredDefaultProvidersUseNativeMessaging(): void
    {
        $oMethod = new ReflectionMethod(HomeController::class, 'isChatApiConfigured');

        self::assertFalse($oMethod->invoke(null, ''));
        self::assertFalse(
            $oMethod->invoke(
                null,
                'https://ph7builder.com/addons/chat/?name=%site_name%&url=%site_url%&skin=4'
            )
        );
        self::assertFalse(
            $oMethod->invoke(
                null,
                'http://addons.hizup.com/chat/?name=%site_name%&url=%site_url%&skin=4'
            )
        );
        self::assertFalse(
            $oMethod->invoke(
                null,
                'http://chat.mikochat.com/g?s=%site_name%&amp;theme=4'
            )
        );
    }

    public function testCustomProviderRemainsAvailable(): void
    {
        $oMethod = new ReflectionMethod(HomeController::class, 'isChatApiConfigured');

        self::assertTrue($oMethod->invoke(null, 'https://chat.example.test/room'));
    }
}
