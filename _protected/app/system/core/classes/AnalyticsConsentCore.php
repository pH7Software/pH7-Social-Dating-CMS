<?php

declare(strict_types=1);

namespace PH7;

use PH7\Framework\Cookie\Cookie;
use PH7\Framework\Security\CSRF\Token;

/** The preference belongs to this browser, independently of the signed-in account. */
final class AnalyticsConsentCore
{
    private const COOKIE = 'analytics_choice';
    private const LIFETIME = 180 * 86400;
    private const DECLINED = 'declined';

    private readonly string $sRevision;

    public function __construct(private readonly string $sCode, private readonly Cookie $oCookie = new Cookie())
    {
        $this->sRevision = trim($sCode) === '' ? '' : hash('sha256', PH7_URL_ROOT . "\n" . $sCode);
    }

    public function isConfigured(): bool
    {
        return $this->sRevision !== '';
    }

    public function isAllowed(): bool
    {
        return $this->isConfigured() && $this->oCookie->get(self::COOKIE) === $this->sRevision;
    }

    public function allowedCode(): string
    {
        return $this->isAllowed() ? $this->sCode : '';
    }

    public function hasChoice(): bool
    {
        return $this->isAllowed() || $this->oCookie->get(self::COOKIE) === self::DECLINED;
    }

    public function formToken(): string
    {
        return (new Token())->generate($this->tokenName());
    }

    public function save(mixed $mChoice, mixed $mToken): bool
    {
        if (!is_string($mToken) || $mToken === '' || !in_array($mChoice, ['allow', 'decline'], true)
            || ($mChoice === 'allow' && !$this->isConfigured())
            || !(new Token())->check($this->tokenName(), $mToken)) {
            return false;
        }

        $this->oCookie->set(self::COOKIE, $mChoice === 'allow' ? $this->sRevision : self::DECLINED, self::LIFETIME);

        return true;
    }

    private function tokenName(): string
    {
        return 'analytics_' . $this->sRevision;
    }
}
