#!/usr/bin/env bash

##
# Title:           pH7Builder Release Database Check
# Description:     Proves fresh schema loading, the 20.2 and 20.3 baselines and 19.4-to-20.0 migration, idempotency, and backup restoration.
#
# Author:          Pierre-Henry Soria <hello@ph7builder.com>
# Copyright:       (c) 2026, Pierre-Henry Soria and pH7Builder contributors.
# License:         MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
##

set -euo pipefail

PROJECT_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
readonly PROJECT_ROOT
readonly DATABASE_HOST="${PH7_RELEASE_DB_HOST:-127.0.0.1}"
readonly DATABASE_PORT="${PH7_RELEASE_DB_PORT:-3306}"
readonly DATABASE_USER="${PH7_RELEASE_DB_ADMIN_USER:-root}"
readonly DATABASE_PASSWORD="${PH7_RELEASE_DB_ADMIN_PASSWORD:-}"
readonly DATABASE_SUFFIX="${PH7_RELEASE_DB_SUFFIX:-$$}"
readonly FRESH_DATABASE="ph7_release_fresh_${DATABASE_SUFFIX}"
readonly UPGRADE_DATABASE="ph7_release_upgrade_${DATABASE_SUFFIX}"
readonly RESTORE_DATABASE="ph7_release_restore_${DATABASE_SUFFIX}"
TEMP_DIRECTORY="$(mktemp -d "${TMPDIR:-/tmp}/ph7-release-db.XXXXXX")"
readonly TEMP_DIRECTORY
readonly MYSQL_CONFIG="$TEMP_DIRECTORY/mysql.cnf"
readonly PREVIOUS_SCHEMA="$TEMP_DIRECTORY/pH7_Core-19.4.0.sql"
readonly BACKUP_FILE="$TEMP_DIRECTORY/pre-upgrade.sql"

if [[ ! "$DATABASE_PORT" =~ ^[0-9]{1,5}$ ]] || [[ ! "$DATABASE_SUFFIX" =~ ^[A-Za-z0-9_]+$ ]]; then
    echo "The release database port or suffix is invalid." >&2
    exit 1
fi

for sCommand in cmp git mysql mysqldump php; do
    if ! command -v "$sCommand" > /dev/null 2>&1; then
        echo "Required command not found: $sCommand" >&2
        exit 1
    fi
done

cleanup() {
    mysql_command --execute="DROP DATABASE IF EXISTS \`$FRESH_DATABASE\`; DROP DATABASE IF EXISTS \`$UPGRADE_DATABASE\`; DROP DATABASE IF EXISTS \`$RESTORE_DATABASE\`;" > /dev/null 2>&1 || true
    rm -rf -- "$TEMP_DIRECTORY"
}
trap cleanup EXIT INT TERM

cat > "$MYSQL_CONFIG" <<EOF
[client]
host=$DATABASE_HOST
port=$DATABASE_PORT
user=$DATABASE_USER
password=$DATABASE_PASSWORD
protocol=tcp
EOF
chmod 0600 "$MYSQL_CONFIG"

mysql_command() {
    mysql --defaults-extra-file="$MYSQL_CONFIG" --batch --skip-column-names "$@"
}

dump_database() {
    local sDatabase="$1"
    local sDestination="$2"
    shift 2
    mysqldump \
        --defaults-extra-file="$MYSQL_CONFIG" \
        --skip-comments \
        --order-by-primary \
        --single-transaction \
        --skip-lock-tables \
        --no-tablespaces \
        --set-gtid-purged=OFF \
        "$@" "$sDatabase" > "$sDestination"
}

assert_query() {
    local sDatabase="$1"
    local sQuery="$2"
    local sExpected="$3"
    local sActual
    sActual="$(mysql_command "$sDatabase" --execute="$sQuery")"
    if [[ "$sActual" != "$sExpected" ]]; then
        echo "Database assertion failed." >&2
        echo "Expected: $sExpected" >&2
        echo "Actual: $sActual" >&2
        exit 1
    fi
}

# The two tagged installers are identical, so one restore exercises both releases.
for baseline in 20.2.0 20.3.0; do
    git -C "$PROJECT_ROOT" show "v$baseline:_install/data/sql/MySQL/pH7_Core.sql" > "$TEMP_DIRECTORY/$baseline.sql"
done
if ! cmp -s "$TEMP_DIRECTORY/20.2.0.sql" "$TEMP_DIRECTORY/20.3.0.sql"; then
    echo "The 20.x releases need separate restore fixtures." >&2
    exit 1
fi

git -C "$PROJECT_ROOT" show "v19.4.0:_install/data/sql/MySQL/pH7_Core.sql" > "$PREVIOUS_SCHEMA"
# MySQL 9.6 removed SHA1(). Adapt only the inactive Ghost profile's random
# placeholder in the historical installer fixture; existing databases already
# contain that value and require no password migration.
if ! mysql_command --execute="SELECT SHA1('compatibility check');" > /dev/null 2>&1; then
    sed 's/SET @sPassword = SHA1(RAND() + UNIX_TIMESTAMP());/SET @sPassword = HEX(RANDOM_BYTES(20));/' \
        "$PREVIOUS_SCHEMA" > "$PREVIOUS_SCHEMA.compatible"
    mv "$PREVIOUS_SCHEMA.compatible" "$PREVIOUS_SCHEMA"
fi

SCHEMA_VERSION_QUERY="SELECT version FROM ph7_modules WHERE vendorName = 'pH7Builder' AND moduleName = 'SQL System Schema' LIMIT 1;"
mysql_command --execute="CREATE DATABASE \`$FRESH_DATABASE\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql_command "$FRESH_DATABASE" < "$PROJECT_ROOT/_install/data/sql/MySQL/pH7_Core.sql"
assert_query "$FRESH_DATABASE" "$SCHEMA_VERSION_QUERY" "1.6.7"
assert_query "$FRESH_DATABASE" "SELECT COUNT(*) FROM ph7_members WHERE profileId = 1 AND username = 'ghost' AND active = 0 AND CHAR_LENGTH(password) = 40;" "1"
assert_query "$FRESH_DATABASE" "SELECT COUNT(*) FROM ph7_sys_mods_enabled WHERE folderName IN ('milestone-celebration', 'profile-faker');" "2"

mysql_command --execute="CREATE DATABASE \`$UPGRADE_DATABASE\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql_command "$UPGRADE_DATABASE" < "$PREVIOUS_SCHEMA"
mysql_command "$UPGRADE_DATABASE" --execute="UPDATE ph7_sys_mods_enabled SET enabled = '0' WHERE folderName = 'blog';"

dump_database "$UPGRADE_DATABASE" "$BACKUP_FILE"

mysql_command "$UPGRADE_DATABASE" < "$PROJECT_ROOT/_repository/upgrade/19.4.0-20.0.0/data/sql/MySQL/upgrade.sql"
mysql_command "$UPGRADE_DATABASE" < "$PROJECT_ROOT/_repository/upgrade/19.4.0-20.0.0/data/sql/MySQL/upgrade.sql"

assert_query "$UPGRADE_DATABASE" "$SCHEMA_VERSION_QUERY" "1.6.7"
assert_query "$UPGRADE_DATABASE" "SELECT COUNT(*) FROM ph7_sys_mods_enabled WHERE folderName = 'milestone-celebration';" "1"
assert_query "$UPGRADE_DATABASE" "SELECT COUNT(*) FROM ph7_sys_mods_enabled WHERE folderName = 'profile-faker';" "1"
assert_query "$UPGRADE_DATABASE" "SELECT enabled FROM ph7_sys_mods_enabled WHERE folderName = 'blog' LIMIT 1;" "0"
assert_query "$UPGRADE_DATABASE" "SELECT CHARACTER_MAXIMUM_LENGTH FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = '$UPGRADE_DATABASE' AND TABLE_NAME = 'ph7_sys_mods_enabled' AND COLUMN_NAME = 'folderName';" "64"

mysql_command --execute="CREATE DATABASE \`$RESTORE_DATABASE\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql_command "$RESTORE_DATABASE" < "$BACKUP_FILE"
assert_query "$RESTORE_DATABASE" "$SCHEMA_VERSION_QUERY" "1.6.6"
assert_query "$RESTORE_DATABASE" "SELECT enabled FROM ph7_sys_mods_enabled WHERE folderName = 'blog' LIMIT 1;" "0"
assert_query "$RESTORE_DATABASE" "SELECT COUNT(*) FROM ph7_sys_mods_enabled WHERE folderName IN ('milestone-celebration', 'profile-faker');" "0"

# Compare installed definitions before changing any member data. Fresh installs
# can have different welcome text and photo settings from existing communities.
dump_database "$FRESH_DATABASE" "$TEMP_DIRECTORY/current-schema.sql" --no-data
mysql_command --execute="DROP DATABASE \`$FRESH_DATABASE\`;"
mysql_command --execute="CREATE DATABASE \`$FRESH_DATABASE\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql_command "$FRESH_DATABASE" < "$TEMP_DIRECTORY/20.3.0.sql"
dump_database "$FRESH_DATABASE" "$TEMP_DIRECTORY/previous-schema.sql" --no-data
if ! cmp -s "$TEMP_DIRECTORY/previous-schema.sql" "$TEMP_DIRECTORY/current-schema.sql"; then
    echo "The installed schema differs from 20.2.0 and 20.3.0. Add and rehearse the upgrade path before release." >&2
    exit 1
fi

# Build the restore fixture on the tagged installer so it retains the old values.
mysql_command "$FRESH_DATABASE" <<'SQL'
UPDATE ph7_settings SET settingValue = 'custom-theme' WHERE settingName = 'defaultTemplate';
UPDATE ph7_sys_mods_enabled SET enabled = '0' WHERE folderName = 'blog';
UPDATE ph7_members SET firstName = 'Upgrade fixture' WHERE profileId = 1;

INSERT INTO ph7_members (
    profileId, email, username, password, firstName, lastName, birthDate, groupId, membershipDate
) VALUES
    (2, 'fixture-a@example.test', 'fixturea', 'dummy-a', 'Test', 'Member', '1991-01-01', 4, NOW()),
    (3, 'fixture-b@example.test', 'fixtureb', 'dummy-b', 'Test', 'Sender', '1992-02-05', 2, NULL);

INSERT INTO ph7_blogs (
    postId, content, pageTitle, metaDescription, metaKeywords, slogan, metaRobots, metaAuthor, metaCopyright
) VALUES (
    'fixture_article', 'Keep this article', 'test', 'test', 'test', 'test', 'test', 'test', 'test'
);

INSERT INTO ph7_payment_transactions (
    checkout_reference_hash, provider, provider_transaction_id, profile_id, membership_id,
    membership_amount, expected_amount, expected_currency, merchant_account,
    sandbox, status, created_at, completed_at
) VALUES
    (REPEAT('a', 64), 'paypal', 'sandbox-history', 2, 4, 19.99, 19.99, 'USD', 'example@example.test', 1, 'completed', NOW(), NOW()),
    (REPEAT('b', 64), 'paypal', NULL, 3, 4, 19.99, 19.99, 'USD', 'example@example.test', 1, 'pending', NOW(), NULL);

INSERT INTO ph7_messages (sender, recipient, title, message, sendDate)
VALUES (3, 2, 'Archive check', 'Test message retained', NOW());

INSERT INTO ph7_albums_pictures (albumId, profileId, name, thumb)
VALUES (1, 2, 'Example', '1-thumb.jpg');

INSERT INTO ph7_pictures (profileId, albumId, title, file, file_cdn_url)
VALUES (2, 1, 'Example', 'fixture.jpg', '');
SQL
dump_database "$FRESH_DATABASE" "$TEMP_DIRECTORY/baseline-dump.sql"
mysql_command --execute="DROP DATABASE \`$RESTORE_DATABASE\`;"
mysql_command --execute="CREATE DATABASE \`$RESTORE_DATABASE\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql_command "$RESTORE_DATABASE" < "$TEMP_DIRECTORY/baseline-dump.sql"
assert_query "$RESTORE_DATABASE" "$SCHEMA_VERSION_QUERY" "1.6.7"
assert_query "$RESTORE_DATABASE" "SELECT settingValue FROM ph7_settings WHERE settingName = 'defaultTemplate';" "custom-theme"
assert_query "$RESTORE_DATABASE" "SELECT settingValue FROM ph7_settings WHERE settingName = 'bgSplashVideo';" "1"
assert_query "$RESTORE_DATABASE" "SELECT settingValue FROM ph7_settings WHERE settingName = 'numberProfileSplashPage';" "44"

# Stable row order and no dump timestamps allow a full comparison, including
# membership, sandbox checkout state, private messages and photo references.
dump_database "$RESTORE_DATABASE" "$TEMP_DIRECTORY/restored.sql"
if ! cmp -s "$TEMP_DIRECTORY/baseline-dump.sql" "$TEMP_DIRECTORY/restored.sql"; then
    echo 'Restoring the 20.x fixture changed its schema or data.' >&2
    exit 1
fi

# Use the throwaway release database only after all migration and restore checks.
php "$PROJECT_ROOT/_tests/Integration/member-lifecycle.php" "$RESTORE_DATABASE"

echo "Fresh schema, 19.4 migration, 20.2 and 20.3 schema checks and backup restoration passed."
