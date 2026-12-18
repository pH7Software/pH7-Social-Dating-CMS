<?php

declare(strict_types=1);

namespace PH7\Test\Unit\App\System\Module\Note;

use PHPUnit\Framework\TestCase;

final class NoteDeleteOwnershipTest extends TestCase
{
    public function testDeleteChecksOwnershipBeforeRemovingRelatedData(): void
    {
        $sController = $this->readProjectFile('note/controllers/MainController.php');
        $sModel = $this->readProjectFile('note/models/NoteModel.php');

        $iOwnershipCheck = strpos($sController, '$oPost = $this->getOwnedPost($iId, $iProfileId);');
        $iCommentDelete = strpos($sController, "CommentCoreModel::deleteRecipient(\$iId, 'note');");

        self::assertIsInt($iOwnershipCheck);
        self::assertIsInt($iCommentDelete);
        self::assertLessThan($iCommentDelete, $iOwnershipCheck);
        self::assertStringContainsString(
            '$this->oNoteModel->deleteCategory($iId, $iProfileId);',
            $sController
        );
        self::assertStringContainsString(
            'WHERE noteId = :noteId AND profileId = :profileId',
            $sModel
        );
    }

    private function readProjectFile(string $sRelativePath): string
    {
        $sContents = file_get_contents(PH7_PATH_SYS_MOD . $sRelativePath);
        self::assertIsString($sContents);

        return $sContents;
    }
}
