<?php

/**
 * @author         Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright      (c) 2026, Pierre-Henry Soria and pH7Builder contributors.
 * @license        MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 */

declare(strict_types=1);

namespace PH7\Test\Unit\Framework\Mvc\Router;

use PH7\Framework\Mvc\Router\Uri;
use PHPUnit\Framework\TestCase;

final class UriTest extends TestCase
{
    public function testUnmappedUrlsUseTheRouterForTheirModuleType(): void
    {
        $this->assertSame(PH7_URL_ROOT . 'm/helloworld/main/index/42', Uri::get('helloworld', 'main', 'index', 42));
        $this->assertSame(PH7_URL_ROOT . PH7_ADMIN_MOD . '/module/index', Uri::get(PH7_ADMIN_MOD, 'module', 'index'));
    }
}
