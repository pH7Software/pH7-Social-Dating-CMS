<?php


/**
 * @author         Pierre-Henry Soria <hello@ph7builder.com>
 * @license        MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 */


declare(strict_types=1);


namespace PH7;


final class MessageReportReference
{
    private const PREFIX = 'urn:ph7:private-message:';
    private const MAX_MESSAGE_ID = 4_294_967_295;


    public static function parseMessageId(mixed $mId): ?int
    {
        $iId = filter_var(
            $mId,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1, 'max_range' => self::MAX_MESSAGE_ID]]
        );


        return $iId === false ? null : $iId;
    }


    public static function fromMessageId(int $iMessageId): string
    {
        if (self::parseMessageId($iMessageId) === null) {
            throw new \InvalidArgumentException('The message ID is outside the supported range.');
        }

        return self::PREFIX . $iMessageId;
    }


    public static function getMessageId(string $sReference): ?int
    {
        if (!str_starts_with($sReference, self::PREFIX)) {
            return null;
        }


        return self::parseMessageId(substr($sReference, strlen(self::PREFIX)));
    }
}

