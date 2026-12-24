<?php

/**
 * @author         Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright      (c) 2026, Pierre-Henry Soria and pH7Builder contributors.
 * @license        MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 * @package        PH7 / Test / Unit / App / System / Module / Comment
 */

declare(strict_types=1);

namespace PH7\Test\Unit\App\System\Module\Comment;

use PH7\CommentCore;
use PH7\CommentCoreModel;
use PH7\CommentModel;
use PH7\Framework\Mvc\Model\Engine\Db;
use PDO;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionProperty;

final class CommentMutationSafetyTest extends TestCase
{
    public function testCommentEditsRequireAuthenticationAndTheRequestedIdentity(): void
    {
        $sPermission = $this->readRepositoryFile(
            'comment/config/Permission.php'
        );
        $sController = $this->readRepositoryFile(
            'comment/controllers/CommentController.php'
        );

        self::assertStringContainsString("['add', 'edit', 'delete']", $sPermission);
        self::assertStringContainsString('if (!$this->isRequestedComment($oComment))', $sController);
        self::assertStringContainsString("Uri::get('error', 'http', 'index', '404')", $sController);
        self::assertStringContainsString("Uri::get('error', 'http', 'index', '403')", $sController);
    }

    public function testCommentMutationSuccessRequiresOneAffectedRow(): void
    {
        $sModel = $this->readRepositoryFile(
            'comment/models/CommentModel.php'
        );

        self::assertSame(2, substr_count($sModel, '$rStmt->rowCount() === 1'));
    }

    #[DataProvider('commentTypes')]
    public function testCommentMutationsRespectCommentAndContentOwnership(string $sTable, int $iRecipient, int $iOwner): void
    {
        $oDatabase = new PDO('sqlite::memory:');
        $oDatabase->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        (new ReflectionProperty(Db::class, 'oInstance'))->setValue(null, (new ReflectionClass(Db::class))->newInstanceWithoutConstructor());
        (new ReflectionProperty(Db::class, 'oDb'))->setValue(null, $oDatabase);
        (new ReflectionProperty(Db::class, 'sPrefix'))->setValue(null, 'ph7_');

        require_once PH7_PATH_SYS . 'core/classes/CommentCore.php';
        require_once PH7_PATH_SYS_MOD . 'comment/inc/class/Comment.php';
        require_once PH7_PATH_SYS_MOD . 'comment/models/CommentModel.php';

        $sCommentTable = 'ph7_comments_' . $sTable;
        $oDatabase->exec("CREATE TABLE $sCommentTable (commentId INTEGER PRIMARY KEY, sender INTEGER, recipient INTEGER, comment TEXT, approved TEXT, updatedDate TEXT)");
        if (in_array($sTable, ['picture', 'video', 'note'], true)) {
            $oDatabase->exec("CREATE TABLE ph7_{$sTable}s ({$sTable}Id INTEGER PRIMARY KEY, profileId INTEGER)");
            $oDatabase->exec("INSERT INTO ph7_{$sTable}s VALUES ($iRecipient, $iOwner)");
        }
        $oDatabase->exec("INSERT INTO $sCommentTable VALUES (1, 20, $iRecipient, 'original', '1', NULL)");
        $oModel = new CommentModel();
        $iUnrelatedMember = 18;

        self::assertFalse(CommentCore::canEdit($iUnrelatedMember, 20, false));
        self::assertFalse($oModel->canDelete(1, $sTable, $iUnrelatedMember, false));
        self::assertFalse($oModel->update(1, $iRecipient, 20, 'forged', '1', '2026-12-23', $sTable, $iUnrelatedMember, false));
        self::assertFalse($oModel->update(1, $iRecipient, $iUnrelatedMember, 'forged', '1', '2026-12-23', $sTable, $iUnrelatedMember, false));
        self::assertFalse($oModel->delete(1, $iRecipient, 20, $sTable, $iUnrelatedMember, false));
        self::assertFalse($oModel->delete(1, $iRecipient, $iUnrelatedMember, $sTable, $iUnrelatedMember, false));
        self::assertFalse($oModel->delete(1, $iUnrelatedMember, 20, $sTable, $iUnrelatedMember, false));
        self::assertFalse($oModel->canDelete(1, $sTable, 0, false));
        self::assertSame([], $oModel->getDeletableCommentIds([1, 999], $sTable, $iUnrelatedMember, false));
        self::assertSame('original', $oDatabase->query("SELECT comment FROM $sCommentTable")->fetchColumn());

        self::assertTrue(CommentCore::canEdit(20, 20, false));
        self::assertTrue($oModel->update(1, $iRecipient, 20, 'author edit', '1', '2026-12-23', $sTable, 20, false));
        self::assertTrue($oModel->canDelete(1, $sTable, 20, false));
        self::assertSame([1], $oModel->getDeletableCommentIds([999, 1, 1], $sTable, 20, false));
        self::assertTrue($oModel->canDelete(1, $sTable, 0, true));
        self::assertSame([1], $oModel->getDeletableCommentIds([1, 999, 1], $sTable, 0, true));
        self::assertTrue($oModel->update(1, $iRecipient, 20, 'moderated', '1', '2026-12-23', $sTable, 0, true));

        self::assertFalse($oModel->update(1, $iRecipient, 20, 'owner edit', '1', '2026-12-23', $sTable, $iOwner, false));
        self::assertSame($sTable !== 'blog', $oModel->canDelete(1, $sTable, $iOwner, false));
        self::assertSame(
            $sTable !== 'blog' ? [1] : [],
            $oModel->getDeletableCommentIds([1], $sTable, $iOwner, false)
        );

        if ($sTable === 'blog') {
            self::assertFalse($oModel->delete(1, $iRecipient, 20, $sTable, $iOwner, false));
            self::assertTrue($oModel->delete(1, $iRecipient, 20, $sTable, 0, true));
        } else {
            self::assertTrue($oModel->delete(1, $iRecipient, 20, $sTable, $iOwner, false));
        }
        self::assertSame(0, (int)$oDatabase->query("SELECT COUNT(*) FROM $sCommentTable")->fetchColumn());

        $oDatabase->exec("INSERT INTO $sCommentTable VALUES (1, 20, $iRecipient, 'original', '1', NULL)");
        self::assertTrue($oModel->delete(1, $iRecipient, 20, $sTable, 20, false));
    }

    public function testAccountDeletionPreservesCommentsOnUnrelatedContent(): void
    {
        $oDatabase = new PDO('sqlite::memory:');
        $oDatabase->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        (new ReflectionProperty(Db::class, 'oInstance'))->setValue(null, (new ReflectionClass(Db::class))->newInstanceWithoutConstructor());
        (new ReflectionProperty(Db::class, 'oDb'))->setValue(null, $oDatabase);
        (new ReflectionProperty(Db::class, 'sPrefix'))->setValue(null, 'ph7_');

        $oDatabase->exec('CREATE TABLE ph7_members (profileId INTEGER PRIMARY KEY)');
        $oDatabase->exec('INSERT INTO ph7_members VALUES (18), (19), (20)');
        foreach (['picture', 'video', 'note'] as $sTable) {
            $oDatabase->exec("CREATE TABLE ph7_{$sTable}s ({$sTable}Id INTEGER PRIMARY KEY, profileId INTEGER)");
            $oDatabase->exec("INSERT INTO ph7_{$sTable}s VALUES (18, 19), (25, 18)");
        }

        foreach (['profile', 'picture', 'video', 'note', 'blog'] as $sTable) {
            $sCommentTable = 'ph7_comments_' . $sTable;
            $oDatabase->exec("CREATE TABLE $sCommentTable (commentId INTEGER PRIMARY KEY, sender INTEGER, recipient INTEGER)");
            $iRecipient = $sTable === 'profile' ? 19 : 18;
            $iOwnedRecipient = $sTable === 'profile' ? 18 : 25;
            $oDatabase->exec("INSERT INTO $sCommentTable VALUES (1, 20, $iRecipient), (2, 18, $iRecipient), (3, 20, $iOwnedRecipient)");
        }

        CommentCoreModel::deleteMemberComments(18);

        foreach (['profile', 'picture', 'video', 'note', 'blog'] as $sTable) {
            $aSurvivingIds = $oDatabase->query("SELECT commentId FROM ph7_comments_$sTable ORDER BY commentId")->fetchAll(PDO::FETCH_COLUMN);
            self::assertSame($sTable === 'blog' ? [1, 3] : [1], $aSurvivingIds);
        }
    }

    public static function commentTypes(): array
    {
        return [
            ['profile', 19, 19],
            ['picture', 18, 19],
            ['video', 18, 19],
            ['note', 18, 19],
            ['blog', 18, 19],
        ];
    }

    private function readRepositoryFile(string $sPath): string
    {
        $sContents = file_get_contents(PH7_PATH_SYS_MOD . $sPath);

        self::assertIsString($sContents);

        return $sContents;
    }
}
