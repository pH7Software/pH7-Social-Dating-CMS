<?php

/**
 * @author         Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright      (c) 2012-2019, Pierre-Henry Soria. All Rights Reserved.
 * @license        MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 */

namespace PH7;

use PH7\Framework\Error\CException\PH7InvalidArgumentException;
use PH7\Framework\Mvc\Model\Engine\Db;
use PH7\Framework\Mvc\Model\Spam as SpamModel;

class MailModel extends MailCoreModel
{
    public const ALL = 0;
    public const INBOX = 1;
    public const OUTBOX = 2;
    public const TRASH = 3;

    public const RECIPIENT_DB_FIELD = 'recipient';
    public const SENDER_DB_FIELD = 'sender';

    public const TRASH_MODE = 'trash';
    public const RESTORE_MODE = 'restore';
    public const DELETE_MODE = 'delete';

    public const MODES = [
        self::TRASH_MODE,
        self::RESTORE_MODE,
        self::DELETE_MODE
    ];

    /**
     * @param int $iRecipient
     * @param int $iMessageId
     *
     * @return \stdClass
     */
    public function readMsg($iRecipient, $iMessageId)
    {
        $rStmt = Db::getInstance()->prepare(
            'SELECT msg.*, m.profileId, m.username, m.firstName FROM' . Db::prefix(DbTableName::MESSAGE) .
            'AS msg LEFT JOIN ' . Db::prefix(DbTableName::MEMBER) . 'AS m ON msg.sender = m.profileId
            WHERE msg.recipient = :recipient AND msg.messageId = :messageId AND NOT FIND_IN_SET(\'recipient\', msg.trash) AND NOT FIND_IN_SET(\'recipient\', msg.toDelete) LIMIT 1'
        );

        $rStmt->bindValue(':recipient', $iRecipient, \PDO::PARAM_INT);
        $rStmt->bindValue(':messageId', $iMessageId, \PDO::PARAM_INT);
        $rStmt->execute();

        return $rStmt->fetch(\PDO::FETCH_OBJ);
    }

    /**
     * @param int $iSender
     * @param int $iMessageId
     *
     * @return \stdClass
     */
    public function readSentMsg($iSender, $iMessageId)
    {
        $rStmt = Db::getInstance()->prepare(
            'SELECT msg.*, m.profileId, m.username, m.firstName FROM' . Db::prefix(DbTableName::MESSAGE) .
            'AS msg LEFT JOIN ' . Db::prefix(DbTableName::MEMBER) . 'AS m ON msg.recipient = m.profileId
            WHERE msg.sender = :sender AND msg.messageId = :messageId AND NOT FIND_IN_SET(\'sender\', msg.toDelete) LIMIT 1'
        );

        $rStmt->bindValue(':sender', $iSender, \PDO::PARAM_INT);
        $rStmt->bindValue(':messageId', $iMessageId, \PDO::PARAM_INT);
        $rStmt->execute();

        return $rStmt->fetch(\PDO::FETCH_OBJ);
    }

    /**
     * @param int $iProfileId
     * @param int $iMessageId
     *
     * @return \stdClass
     */
    public function readTrashMsg($iProfileId, $iMessageId)
    {
        $rStmt = Db::getInstance()->prepare(
            'SELECT msg.*, m.profileId, m.username, m.firstName FROM' . Db::prefix(DbTableName::MESSAGE) .
            'AS msg LEFT JOIN ' . Db::prefix(DbTableName::MEMBER) . 'AS m ON msg.sender = m.profileId
            WHERE msg.recipient = :profileId AND msg.messageId = :messageId AND FIND_IN_SET(\'recipient\', msg.trash)
            AND NOT FIND_IN_SET(\'recipient\', msg.toDelete) LIMIT 1'
        );

        $rStmt->bindValue(':profileId', $iProfileId, \PDO::PARAM_INT);
        $rStmt->bindValue(':messageId', $iMessageId, \PDO::PARAM_INT);
        $rStmt->execute();

        return $rStmt->fetch(\PDO::FETCH_OBJ);
    }

    /**
     * Send a message.
     *
     * @param int    $iSender
     * @param int    $iRecipient
     * @param string $sTitle
     * @param string $sMessage
     * @param string $sCreatedDate
     *
     * @return bool|int returns the ID of the message on success or FALSE on failure
     */
    public function sendMsg($iSender, $iRecipient, $sTitle, $sMessage, $sCreatedDate)
    {
        $rStmt = Db::getInstance()->prepare(
            'INSERT INTO' . Db::prefix(DbTableName::MESSAGE) . '(sender, recipient, title, message, sendDate, status)
            VALUES (:sender, :recipient, :title, :message, :sendDate, :status)'
        );
        $rStmt->bindValue(':sender', $iSender, \PDO::PARAM_INT);
        $rStmt->bindValue(':recipient', $iRecipient, \PDO::PARAM_INT);
        $rStmt->bindValue(':title', $sTitle, \PDO::PARAM_STR);
        $rStmt->bindValue(':message', $sMessage, \PDO::PARAM_STR);
        $rStmt->bindValue(':sendDate', $sCreatedDate, \PDO::PARAM_STR);
        $rStmt->bindValue(':status', self::UNREAD_STATUS, \PDO::PARAM_INT);

        return $rStmt->execute() ? Db::getInstance()->lastInsertId() : false;
    }

    /**
     * @param int $iRecipient
     * @param int $iMessageId
     *
     * @return bool
     */
    public function deleteMsg($iRecipient, $iMessageId)
    {
        $rStmt = Db::getInstance()->prepare('DELETE FROM' . Db::prefix(DbTableName::MESSAGE) . 'WHERE recipient = :recipient AND messageId = :messageId LIMIT 1');
        $rStmt->bindValue(':recipient', $iRecipient, \PDO::PARAM_INT);
        $rStmt->bindValue(':messageId', $iMessageId, \PDO::PARAM_INT);

        return $rStmt->execute();
    }

    /**
     * @param int $iMessageId
     *
     * @return bool
     */
    public function adminDeleteMsg($iMessageId)
    {
        $rStmt = Db::getInstance()->prepare('DELETE FROM' . Db::prefix(DbTableName::MESSAGE) . 'WHERE messageId = :messageId LIMIT 1');
        $rStmt->bindValue(':messageId', $iMessageId, \PDO::PARAM_INT);

        return $rStmt->execute();
    }

    public function setReadMsg(int $iProfileId, int $iMessageId): void
    {
        $rStmt = Db::getInstance()->prepare(
            'UPDATE' . Db::prefix(DbTableName::MESSAGE) .
            'SET status = :status WHERE recipient = :recipient AND messageId = :messageId LIMIT 1'
        );
        $rStmt->bindValue(':recipient', $iProfileId, \PDO::PARAM_INT);
        $rStmt->bindValue(':messageId', $iMessageId, \PDO::PARAM_INT);
        $rStmt->bindValue(':status', self::READ_STATUS, \PDO::PARAM_INT);
        $rStmt->execute();
        Db::free($rStmt);
    }

    /**
     * @param int $iMessageId
     *
     * @return \stdClass|false
     */
    public function getMsg($iMessageId)
    {
        $rStmt = Db::getInstance()->prepare('SELECT * FROM' . Db::prefix(DbTableName::MESSAGE) . 'WHERE messageId = :messageId LIMIT 1');
        $rStmt->bindValue(':messageId', $iMessageId, \PDO::PARAM_INT);
        $rStmt->execute();

        return $rStmt->fetch(\PDO::FETCH_OBJ);
    }

    /**
     * Set message to 'trash' or 'toDelete'.
     *
     * @param int    $iProfileId User ID
     * @param int    $iMessageId Message ID
     * @param string $sMode      Set to this category. Choose between 'trash', 'restore' and 'delete'
     *
     * @throws PH7InvalidArgumentException
     *
     * @return bool
     */
    public function setTo($iProfileId, $iMessageId, $sMode)
    {
        if (!in_array($sMode, self::MODES, true)) {
            throw new PH7InvalidArgumentException(sprintf('Invalid set mode: "%s"!', $sMode));
        }

        $oData = $this->getMsg($iMessageId);
        if (
            !$oData
            || ((int)$oData->sender !== (int)$iProfileId && (int)$oData->recipient !== (int)$iProfileId)
        ) {
            return false;
        }

        $sFieldId = (int)$oData->sender === (int)$iProfileId ?
            self::SENDER_DB_FIELD :
            self::RECIPIENT_DB_FIELD;
        $sOtherFieldId = $sFieldId === self::SENDER_DB_FIELD ? self::RECIPIENT_DB_FIELD : self::SENDER_DB_FIELD;
        $sField = $sMode === self::DELETE_MODE ? 'toDelete' : 'trash';

        // Preserve concurrent actions by the other member using the current row.
        if ((int)$oData->sender === (int)$oData->recipient) {
            $sValue = $sMode === self::RESTORE_MODE ? "''" : "'sender,recipient'";
        } elseif ($sMode === self::RESTORE_MODE) {
            $sValue = sprintf("CASE WHEN FIND_IN_SET('%s', %s) THEN '%s' ELSE '' END", $sOtherFieldId, $sField, $sOtherFieldId);
        } else {
            $sValue = sprintf("CASE WHEN FIND_IN_SET('%s', %s) THEN 'sender,recipient' ELSE '%s' END", $sOtherFieldId, $sField, $sFieldId);
        }

        $sSqlQuery = sprintf(
            'UPDATE %s SET %s = %s WHERE %s = :profileId AND messageId = :messageId',
            Db::prefix(DbTableName::MESSAGE),
            $sField,
            $sValue,
            $sFieldId
        );
        $rStmt = Db::getInstance()->prepare($sSqlQuery);
        $rStmt->bindValue(':profileId', $iProfileId, \PDO::PARAM_INT);
        $rStmt->bindValue(':messageId', $iMessageId, \PDO::PARAM_INT);

        return $rStmt->execute();
    }

    /**
     * @param int|string $mLooking
     * @param bool       $bCount
     * @param string     $sOrderBy
     * @param int        $iSort
     * @param int        $iOffset
     * @param int        $iLimit
     * @param int|null   $iProfileId
     * @param int        $iType
     *
     * @return int|array
     */
    public function search($mLooking, $bCount, $sOrderBy, $iSort, $iOffset, $iLimit, $iProfileId = null, $iType = self::ALL)
    {
        $bCount = (bool)$bCount;
        $iOffset = (int)$iOffset;
        $iLimit = (int)$iLimit;
        $mLooking = trim($mLooking);
        $bDigitSearch = ctype_digit($mLooking);

        $sSqlLimit = !$bCount ? ' LIMIT :offset, :limit' : '';
        $sSqlSelect = !$bCount ? '*' : 'COUNT(messageId)';
        $sSqlFind = ' ' . ($bDigitSearch ? '(messageId = :looking)' : '(title LIKE :looking OR message LIKE :looking OR username LIKE :looking OR firstName LIKE :looking OR lastName LIKE :looking)');
        $sSqlOrder = SearchCoreModel::order($sOrderBy, $iSort);

        if ($iProfileId === null) {
            return $bCount ? 0 : [];
        }

        switch (true) {
            case $iType === self::INBOX:
                $sSql = 'msg.sender = m.profileId WHERE (msg.recipient = :profileId) AND (NOT FIND_IN_SET(\'recipient\', msg.trash)) AND (NOT FIND_IN_SET(\'recipient\', msg.toDelete)) AND';
                break;
            case $iType === self::OUTBOX:
                $sSql = 'msg.recipient = m.profileId WHERE (msg.sender = :profileId) AND (NOT FIND_IN_SET(\'sender\', msg.toDelete)) AND';
                break;
            case $iType === self::TRASH:
                $sSql = 'msg.sender = m.profileId WHERE (msg.recipient = :profileId) AND (FIND_IN_SET(\'recipient\', msg.trash)) AND
                (NOT FIND_IN_SET(\'recipient\', msg.toDelete)) AND';
                break;
            default:
                // All messages, scoped to the authenticated profile to avoid cross-member leakage.
                $sSql = 'msg.sender = m.profileId WHERE ((msg.recipient = :profileId) OR (msg.sender = :profileId)) AND';
        }

        $rStmt = Db::getInstance()->prepare('SELECT ' . $sSqlSelect . ' FROM' . Db::prefix(DbTableName::MESSAGE) . 'AS msg LEFT JOIN ' . Db::prefix(DbTableName::MEMBER) . 'AS m ON ' .
            $sSql . $sSqlFind . $sSqlOrder . $sSqlLimit);

        if ($bDigitSearch) {
            $rStmt->bindValue(':looking', $mLooking, \PDO::PARAM_INT);
        } else {
            $rStmt->bindValue(':looking', '%' . $mLooking . '%', \PDO::PARAM_STR);
        }

        if ($iProfileId !== null) {
            $iProfileId = (int)$iProfileId;
            $rStmt->bindParam(':profileId', $iProfileId, \PDO::PARAM_INT);
        }

        if (!$bCount) {
            $rStmt->bindParam(':offset', $iOffset, \PDO::PARAM_INT);
            $rStmt->bindParam(':limit', $iLimit, \PDO::PARAM_INT);
        }

        $rStmt->execute();

        $mData = $bCount ? (int)$rStmt->fetchColumn() : $rStmt->fetchAll(\PDO::FETCH_OBJ);

        Db::free($rStmt);

        return $mData;
    }

    /**
     * Check Duplicate Contents.
     *
     * @param int    $iSenderId Sender's ID
     * @param string $sMsg      Message content
     *
     * @return bool returns TRUE if similar content was found in the table, FALSE otherwise
     */
    public function isDuplicateContent($iSenderId, $sMsg)
    {
        return SpamModel::detectDuplicate(
            $sMsg,
            'message',
            'sender',
            $iSenderId,
            DbTableName::MESSAGE,
            'AND NOT FIND_IN_SET(\'recipient\', toDelete)'
        );
    }

    /**
     * To prevent spam!
     *
     * @param int    $iSenderId
     * @param int    $iWaitTime    In minutes!
     * @param string $sCurrentTime In date format: 0000-00-00 00:00:00
     *
     * @return bool Return TRUE if the weather was fine, otherwise FALSE
     */
    public function checkWaitSend($iSenderId, $iWaitTime, $sCurrentTime)
    {
        $rStmt = Db::getInstance()->prepare('SELECT messageId FROM' . Db::prefix(DbTableName::MESSAGE) . 'WHERE sender = :sender AND DATE_ADD(sendDate, INTERVAL :waitTime MINUTE) > :currentTime LIMIT 1');
        $rStmt->bindValue(':sender', $iSenderId, \PDO::PARAM_INT);
        $rStmt->bindValue(':waitTime', $iWaitTime, \PDO::PARAM_INT);
        $rStmt->bindValue(':currentTime', $sCurrentTime, \PDO::PARAM_STR);
        $rStmt->execute();

        return $rStmt->rowCount() === 0;
    }
}
