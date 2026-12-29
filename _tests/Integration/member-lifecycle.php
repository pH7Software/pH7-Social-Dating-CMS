<?php

/**
 * @license MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 */

declare(strict_types=1);

use PH7\AdminCoreModel;
use PH7\Framework\Mvc\Model\Engine\Db;
use PH7\SearchQueryCore;

if (PHP_SAPI !== 'cli' || !preg_match('/^ph7_release_restore_[A-Za-z0-9_]+$/D', $argv[1] ?? '')) {
    exit(1);
}

require dirname(__DIR__) . '/Unit/bootstrap.php';
define('PH7_GHOST_USERNAME', 'ghost');

$sHost = getenv('PH7_RELEASE_DB_HOST') ?: '127.0.0.1';
$iPort = (int)(getenv('PH7_RELEASE_DB_PORT') ?: 3306);
$oDb = Db::getInstance(
    "mysql:host=$sHost;port=$iPort;dbname={$argv[1]};charset=utf8mb4",
    getenv('PH7_RELEASE_DB_ADMIN_USER') ?: 'root',
    getenv('PH7_RELEASE_DB_ADMIN_PASSWORD') ?: '',
    [],
    'ph7_'
);
if (!$oDb->beginTransaction()) {
    throw new RuntimeException('Could not start the release fixture transaction.');
}

try {
    $oDb->exec("INSERT INTO ph7_members (
        profileId, email, username, password, firstName, lastName, birthDate, groupId, membershipDate
    ) VALUES
        (501, 'retired@example.test', 'fixturegone', 'dummy', 'Fixture', 'Member', '1991-01-01', 4, NOW()),
        (502, 'retained@example.test', 'fixturekept', 'dummy', 'Fixture', 'Member', '1992-02-05', 4, NOW())");
    $oDb->exec("INSERT INTO ph7_members_privacy (profileId, searchProfile) VALUES (501, 'yes'), (502, 'yes')");
    $oDb->exec('INSERT INTO ph7_members_notifications (profileId, newMsg, friendRequest) VALUES (501, 0, 1), (502, 1, 0)');
    $oDb->exec("INSERT INTO ph7_messages (sender, recipient, title, message, sendDate) VALUES
        (501, 502, 'Sent', 'Fixture', NOW()), (502, 501, 'Received', 'Fixture', NOW()),
        (502, 1, 'Unrelated', 'Retained', NOW())");

    $oMembers = new class extends AdminCoreModel {
        public function __construct()
        {
            $this->cache = (new \PH7\Framework\Cache\Cache)->enabled(false);
        }
    };
    $aSearch = [SearchQueryCore::KEYWORD => 'fixturegone'];
    if ($oMembers->search($aSearch, true, 0, 1) !== 1) {
        throw new RuntimeException('The opted-in staging member must appear before suspension.');
    }
    if (!$oMembers->ban(501, 1) || $oMembers->search($aSearch, true, 0, 1) !== 0) {
        throw new RuntimeException('A suspended staging member stayed in discovery.');
    }
    if (!$oMembers->ban(501, 0) || $oMembers->search($aSearch, true, 0, 1) !== 1) {
        throw new RuntimeException('The reinstated staging member did not return to discovery.');
    }

    $oMembers->delete(501, 'fixturegone');
    if ($oMembers->search($aSearch, true, 0, 1) !== 0) {
        throw new RuntimeException('The removed staging profile is still discoverable.');
    }
    foreach (['members', 'members_privacy', 'members_notifications'] as $sTable) {
        $aIds = $oDb->query('SELECT profileId FROM' . Db::prefix($sTable) . 'WHERE profileId IN (501, 502)')->fetchAll(PDO::FETCH_COLUMN);
        if (array_map('intval', $aIds) !== [502]) {
            throw new RuntimeException('Unexpected member state after deletion in ' . $sTable);
        }
    }
    $rMessages = $oDb->query('SELECT title FROM ph7_messages WHERE sender IN (501, 502) OR recipient IN (501, 502)');
    if ($rMessages->fetchAll(PDO::FETCH_COLUMN) !== ['Unrelated']) {
        throw new RuntimeException('Member removal must clear both directions and preserve unrelated mail.');
    }
} finally {
    $oDb->rollBack();
}

fwrite(STDOUT, "PASS: suspension, reinstatement and deleted member discovery, preferences and messages.\n");
