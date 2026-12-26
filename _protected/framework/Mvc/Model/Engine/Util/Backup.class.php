<?php
/**
 * @title            Backup (Database) Class
 * @desc             Backs up the database.
 *
 * @author           Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright        (c) 2011-2022, Pierre-Henry Soria. All Rights Reserved.
 * @license          MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 * @package          PH7 / Framework / Mvc / Model / Engine / Util
 * @version          1.3
 * @history          04/13/2014 - Replaced the bzip2 compression program by gzip because bzip2 is much too slow to compress and uncompress files and the compression is only a little higher.
 *                   In addition, gzip is much more common on shared hosting that bzip2.
 */

declare(strict_types=1);

namespace PH7\Framework\Mvc\Model\Engine\Util;

defined('PH7') or exit('Restricted access');

use PH7\Framework\Config\Config;
use PH7\Framework\Core\Kernel;
use PH7\Framework\Date\CDateTime;
use PH7\Framework\File\GenerableFile;
use PH7\Framework\Mvc\Model\Engine\Db;
use PH7\Framework\Navigation\Browser;

class Backup implements GenerableFile
{
    public const SQL_FILE_EXT = 'sql';
    public const ARCHIVE_FILE_EXT = 'gz';

    private const GZIP_COMPRESS_LEVEL = 9;
    private const CHUNK_SIZE = 65_536;

    private ?string $sPath;

    private string $sSql;

    /**
     * @param string|null $sFullPath Can be null for showing the data only ( by using Backup->back()->show() ).
     */
    public function __construct(?string $sFullPath = null)
    {
        $this->sPath = $sFullPath;
    }

    /**
     * Makes a SQL contents backup.
     */
    public function back(): self
    {
        $this->sSql = $this->getHeaderContents() . "SET FOREIGN_KEY_CHECKS=0;\r\n\r\n";

        $aTables = [];
        $oAllTables = Db::showTables();
        while ($aRow = $oAllTables->fetch(\PDO::FETCH_NUM)) {
            $aTables[] = $aRow[0];
        }
        unset($oAllTables);

        $oDb = Db::getInstance();

        // Loop through tables
        foreach ($aTables as $sTable) {
            $sQuotedTable = self::quoteIdentifier($sTable);
            $rResult = $oDb->query('SHOW CREATE TABLE ' . $sQuotedTable);
            $aCreateTable = $rResult !== false ? $rResult->fetch(\PDO::FETCH_NUM) : false;
            if (!is_array($aCreateTable) || !isset($aCreateTable[1]) || !is_string($aCreateTable[1])) {
                throw new \RuntimeException('Unable to read the structure of database table "' . $sTable . '".');
            }

            $this->sSql .= "--\r\n-- Table: $sTable\r\n--\r\n\r\n";
            $this->sSql .= 'DROP TABLE IF EXISTS ' . $sQuotedTable . ";\r\n\r\n";
            $this->sSql .= $aCreateTable[1] . ";\r\n\r\n";
            unset($rResult);

            $rResult = $oDb->query('SELECT * FROM ' . $sQuotedTable);
            if ($rResult === false) {
                throw new \RuntimeException('Unable to read the data of database table "' . $sTable . '".');
            }

            $bHasRows = false;
            while ($aRow = $rResult->fetch(\PDO::FETCH_ASSOC)) {
                $bHasRows = true;
                $this->sSql .= self::buildInsertStatement(
                    $sTable,
                    $aRow,
                    static fn (string $sValue): string|false => $oDb->quote($sValue, \PDO::PARAM_STR)
                );
            }

            if ($rResult->errorCode() !== '00000') {
                throw new \RuntimeException('Unable to finish reading database table "' . $sTable . '".');
            }

            if ($bHasRows) {
                $this->sSql .= "\r\n\r\n";
            }
            unset($rResult);
        }
        unset($oDb);

        $this->sSql .= "SET FOREIGN_KEY_CHECKS=1;\r\n";

        return $this;
    }

    /**
     * Gets the SQL contents.
     */
    public function show(): string
    {
        return $this->sSql;
    }

    /**
     * Saves the backup in the server.
     */
    public function save(): void
    {
        $this->saveToServer(false);
    }

    /**
     * Saves a gzip archive on the server.
     */
    public function saveArchive(): void
    {
        $this->saveToServer(true);
    }

    /**
     * Restore SQL backup file.
     *
     * @return bool|string Returns TRUE if there are no errors, otherwise returns "the error message".
     */
    public function restore()
    {
        $mRet = Various::execQueryFile($this->sPath);
        return $mRet !== true ? print_r($mRet, true) : true;
    }

    /**
     * Restore the gzip compressed archive backup.
     *
     * @return bool|string Returns TRUE if there are no errors, otherwise returns "the error message".
     */
    public function restoreArchive()
    {
        $rArchive = gzopen($this->sPath, 'r');

        $sSqlContent = '';
        while (!feof($rArchive)) {
            $sSqlContent .= gzread($rArchive, filesize($this->sPath));
        }

        gzclose($rArchive);

        $sSqlContent = str_replace(PH7_TABLE_PREFIX, Db::prefix(), $sSqlContent);
        $oDb = Db::getInstance();
        $rStmt = $oDb->exec($sSqlContent);
        unset($sSqlContent);

        return $rStmt === false ? print_r($oDb->errorInfo(), true) : true;
    }

    /**
     * Download the backup on the desktop.
     */
    public function download(): void
    {
        $this->downloadBackup();
    }

    /**
     * Download the backup in the gzip compressed archive on the desktop.
     */
    public function downloadArchive(): void
    {
        $this->downloadBackup(true);
    }

    /**
     * Returns the SQL header containing useful information relative to the backup.
     */
    public function getHeaderContents(): string
    {
        $sSql = "-- Database Backup\n" .
            '-- ' . Kernel::SOFTWARE_NAME . ' ' . Kernel::SOFTWARE_VERSION . ', Build ' . Kernel::SOFTWARE_BUILD . "\r\n" .
            '-- Database name: ' . Config::getInstance()->values['database']['name'] . "\r\n" .
            '-- Created on ' . (new CDateTime)->get()->dateTime() . "\r\n" .
            "--\r\n\r\n";

        return $sSql;
    }

    private function saveToServer(bool $bArchive): void
    {
        if (!isset($this->sSql) || $this->sSql === '' || empty($this->sPath)) {
            throw new \RuntimeException('Missing backup data or destination.');
        }

        // Keep the previous dump available until a complete replacement can be renamed in place.
        $sDirectory = realpath(dirname($this->sPath));
        if ($sDirectory === false || !is_dir($sDirectory) || is_link($this->sPath)) {
            throw new \RuntimeException('Invalid backup destination.');
        }

        $sTemporary = @tempnam($sDirectory, 'ph7-backup-');
        if ($sTemporary === false) {
            throw new \RuntimeException('Unable to create a temporary backup file.');
        }

        try {
            // tempnam() may fall back to the system temporary directory.
            if (dirname($sTemporary) !== $sDirectory) {
                throw new \RuntimeException('Unable to stage the backup in its destination folder.');
            }

            $this->writeDump($sTemporary, $bArchive);
            if (!@rename($sTemporary, $this->sPath)) {
                throw new \RuntimeException('Unable to replace the database backup.');
            }
        } finally {
            if (is_file($sTemporary)) {
                @unlink($sTemporary);
            }
        }
    }

    private function writeDump(string $sTemporary, bool $bArchive): void
    {
        $oCompressor = $bArchive ? deflate_init(ZLIB_ENCODING_GZIP) : null;
        if ($oCompressor === false) {
            throw new \RuntimeException('Unable to start gzip compression.');
        }

        $rFile = @fopen($sTemporary, 'wb');
        if ($rFile === false) {
            throw new \RuntimeException('Unable to open the backup file.');
        }

        // Count the actual bytes written, including the gzip footer, without buffering a second dump.
        $iWritten = 0;
        $iLength = strlen($this->sSql);
        try {
            for ($iOffset = 0; $iOffset < $iLength; $iOffset += self::CHUNK_SIZE) {
                $sData = substr($this->sSql, $iOffset, self::CHUNK_SIZE);
                if ($oCompressor !== null) {
                    $iMode = $iOffset + self::CHUNK_SIZE >= $iLength ? ZLIB_FINISH : ZLIB_NO_FLUSH;
                    $sData = deflate_add($oCompressor, $sData, $iMode);
                }
                if ($sData === false || @fwrite($rFile, $sData) !== strlen($sData)) {
                    throw new \RuntimeException('Unable to write the database backup.');
                }
                $iWritten += strlen($sData);
            }
            $bFlushed = @fflush($rFile);
        } finally {
            $bClosed = @fclose($rFile);
        }

        clearstatcache(true, $sTemporary);
        if (!$bFlushed || !$bClosed || $iWritten === 0 || @filesize($sTemporary) !== $iWritten) {
            throw new \RuntimeException('Incomplete database backup.');
        }
    }

    private static function buildInsertStatement(string $sTable, array $aRow, callable $cQuote): string
    {
        if ($aRow === []) {
            throw new \RuntimeException('Unable to serialize an empty database row.');
        }

        $aColumns = [];
        $aValues = [];

        foreach ($aRow as $sColumn => $mValue) {
            $aColumns[] = self::quoteIdentifier((string)$sColumn);
            $aValues[] = self::serializeValue($mValue, $cQuote);
        }

        return 'INSERT INTO ' . self::quoteIdentifier($sTable) . ' (' . implode(', ', $aColumns) .
            ') VALUES (' . implode(', ', $aValues) . ");\n";
    }

    private static function serializeValue(mixed $mValue, callable $cQuote): string
    {
        if ($mValue === null) {
            return 'NULL';
        }

        $mQuotedValue = $cQuote((string)$mValue);
        if (!is_string($mQuotedValue)) {
            throw new \RuntimeException('Unable to quote a database value for backup.');
        }

        return $mQuotedValue;
    }

    private static function quoteIdentifier(string $sIdentifier): string
    {
        return '`' . str_replace('`', '``', $sIdentifier) . '`';
    }

    /**
     * Generic method that allows you to download a file or a SQL gzip file compressed archive.
     *
     * @param bool $bArchive If TRUE, the string will be compressed in gzip.
     *
     * @return void
     */
    private function downloadBackup(bool $bArchive = false): void
    {
        ob_start();
        /***** Set Headers *****/
        (new Browser)->noCache(); // No cache
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename=' . $this->sPath);

        /***** Show the SQL contents *****/
        echo $bArchive ? gzencode($this->sSql, self::GZIP_COMPRESS_LEVEL, FORCE_GZIP) : $this->sSql;

        /***** Catch output *****/
        $sBuffer = ob_get_contents();
        ob_end_clean();
        echo $sBuffer;
        exit;
    }
}
