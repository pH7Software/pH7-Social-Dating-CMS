<?php

declare(strict_types=1);

namespace PH7\Cli\Module;

final class ModulePackage
{
    private const MAX_ARCHIVE_BYTES = 25 * 1024 * 1024;
    private const MAX_EXPANDED_BYTES = 100 * 1024 * 1024;
    private const MAX_ENTRIES = 2000;

    public function __construct(private readonly string $sProjectRoot)
    {
    }

    public function stage(string $sArchive, string $sSha256): string
    {
        if (!is_file($sArchive) || !is_readable($sArchive) || filesize($sArchive) > self::MAX_ARCHIVE_BYTES) {
            throw new \RuntimeException('Choose a readable ZIP package of up to 25 MiB.');
        }
        if (!preg_match('/\A[0-9a-f]{64}\z/i', $sSha256)) {
            throw new \RuntimeException('Provide the 64-character SHA-256 from the trusted download.');
        }

        $sRepository = $this->sProjectRoot . '/_repository/module';
        if (!is_dir($sRepository) || !is_dir($this->sProjectRoot . '/_protected/app/modules')) {
            throw new \RuntimeException('Run this command from a standard pH7Builder installation.');
        }

        $sStage = $this->sProjectRoot . '/_repository/.module-stage-' . bin2hex(random_bytes(12));
        if (!mkdir($sStage, 0700)) {
            throw new \RuntimeException('Could not prepare the module staging directory.');
        }

        $oZip = new \ZipArchive();
        $bZipOpen = false;
        try {
            // Hash and extract the same private snapshot, even if the original download changes.
            $sSnapshot = $sStage . '/package.zip';
            $iBytes = $this->copyStream(fopen($sArchive, 'rb'), $sSnapshot, self::MAX_ARCHIVE_BYTES + 1);
            if ($iBytes > self::MAX_ARCHIVE_BYTES
                || !hash_equals(strtolower($sSha256), (string)hash_file('sha256', $sSnapshot))) {
                throw new \RuntimeException('The SHA-256 does not match the downloaded package, or it exceeds 25 MiB.');
            }

            $bZipOpen = $oZip->open($sSnapshot, \ZipArchive::RDONLY | \ZipArchive::CHECKCONS) === true;
            if (!$bZipOpen) {
                throw new \RuntimeException('The file is not a valid ZIP package.');
            }
            $sModule = $this->validate($oZip);
            $sTarget = $sRepository . '/' . $sModule;
            $this->requireAvailable($sModule, $sTarget);
            for ($i = 0; $i < $oZip->numFiles; ++$i) {
                $this->extractEntry($oZip, $i, $sStage);
            }

            $aConfig = @parse_ini_file($sStage . '/' . $sModule . '/config/config.ini', true, INI_SCANNER_RAW);
            if (!is_array($aConfig) || empty($aConfig['module.information']['name'])
                || empty($aConfig['module.information']['version'])) {
                throw new \RuntimeException('The ZIP does not contain a valid module configuration.');
            }
            $this->requireAvailable($sModule, $sTarget);
            if (!rename($sStage . '/' . $sModule, $sTarget)) {
                throw new \RuntimeException('Could not move the package into Module Manager.');
            }

            return $sModule;
        } finally {
            if ($bZipOpen) {
                $oZip->close();
            }
            if (is_dir($sStage)) {
                $this->removeStage($sStage);
            }
        }
    }

    private function validate(\ZipArchive $oZip): string
    {
        if ($oZip->numFiles < 1 || $oZip->numFiles > self::MAX_ENTRIES) {
            throw new \RuntimeException('The ZIP has an unsupported number of entries.');
        }

        $sModule = '';
        $iTotal = 0;
        $aPaths = [];
        $bConfig = false;
        for ($i = 0; $i < $oZip->numFiles; ++$i) {
            $aEntry = $oZip->statIndex($i);
            $sName = $aEntry['name'] ?? '';
            $bDirectory = str_ends_with($sName, '/');
            $aParts = explode('/', $bDirectory ? substr($sName, 0, -1) : $sName);
            $sRoot = $aParts[0];
            if (!preg_match('/\A[a-z0-9-]{2,35}\z/i', $sRoot)
                || (!$bDirectory && count($aParts) < 2)
                || strlen($sName) > 512
                || ($sModule !== '' && $sModule !== $sRoot)) {
                throw new \RuntimeException('The ZIP must contain one module folder.');
            }
            $sModule = $sRoot;
            foreach ($aParts as $sPart) {
                if (!preg_match('/\A[A-Za-z0-9_][A-Za-z0-9_.-]*\z/', $sPart) || str_ends_with($sPart, '.')) {
                    throw new \RuntimeException('The ZIP contains an unsafe file path.');
                }
            }

            $sKey = strtolower(implode('/', $aParts));
            if (array_key_exists($sKey, $aPaths)) {
                throw new \RuntimeException('The ZIP contains duplicate file paths.');
            }
            $aPaths[$sKey] = $bDirectory;
            if (!$oZip->getExternalAttributesIndex($i, $iPlatform, $iAttributes)) {
                throw new \RuntimeException('Could not inspect a ZIP entry.');
            }
            $iType = ($iAttributes >> 16) & 0170000;
            if ($iPlatform === \ZipArchive::OPSYS_UNIX && $iType !== 0
                && $iType !== ($bDirectory ? 0040000 : 0100000)) {
                throw new \RuntimeException('The ZIP contains a link or a special file.');
            }

            $iTotal += $aEntry['size'];
            if ($iTotal > self::MAX_EXPANDED_BYTES) {
                throw new \RuntimeException('The expanded ZIP exceeds 100 MiB.');
            }
            $bConfig = $bConfig || (!$bDirectory && $sName === $sModule . '/config/config.ini' && $aEntry['size'] > 0);
        }

        foreach ($aPaths as $sKey => $bDirectory) {
            $sParent = dirname($sKey);
            while ($sParent !== '.') {
                if (isset($aPaths[$sParent]) && !$aPaths[$sParent]) {
                    throw new \RuntimeException('The ZIP contains a file and folder with the same path.');
                }
                $sParent = dirname($sParent);
            }
        }

        if (!$bConfig) {
            throw new \RuntimeException('The module configuration file is missing.');
        }

        return $sModule;
    }

    private function requireAvailable(string $sModule, string $sTarget): void
    {
        foreach ([$sTarget, $this->sProjectRoot . '/_protected/app/modules/' . $sModule,
            $this->sProjectRoot . '/_protected/app/system/modules/' . $sModule] as $sPath) {
            if (file_exists($sPath) || is_link($sPath)) {
                throw new \RuntimeException('A module with that name already exists. Back it up before following its update instructions.');
            }
        }
    }

    private function extractEntry(\ZipArchive $oZip, int $iIndex, string $sStage): void
    {
        $aEntry = $oZip->statIndex($iIndex);
        $sPath = $sStage . '/' . $aEntry['name'];
        $bDirectory = str_ends_with($sPath, '/');
        $sParent = $bDirectory ? $sPath : dirname($sPath);
        if (!is_dir($sParent) && !mkdir($sParent, 0755, true)) {
            throw new \RuntimeException('Could not create a module folder.');
        }
        if ($bDirectory) {
            return;
        }

        $iBytes = $this->copyStream($oZip->getStreamIndex($iIndex), $sPath, $aEntry['size'] + 1);
        if ($iBytes !== $aEntry['size']) {
            throw new \RuntimeException('The ZIP entry size is invalid.');
        }
    }

    /** @param resource|false $rInput */
    private function copyStream($rInput, string $sPath, int $iLimit): int
    {
        if ($rInput === false) {
            throw new \RuntimeException('Could not read the package or a ZIP entry.');
        }
        try {
            $rOutput = fopen($sPath, 'xb');
            if ($rOutput === false) {
                throw new \RuntimeException('Could not create a staging file.');
            }
            try {
                $iBytes = stream_copy_to_stream($rInput, $rOutput, $iLimit);
                if ($iBytes === false) {
                    throw new \RuntimeException('Could not copy the package or a ZIP entry.');
                }

                return $iBytes;
            } finally {
                fclose($rOutput);
            }
        } finally {
            fclose($rInput);
        }
    }

    private function removeStage(string $sStage): void
    {
        $oFiles = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($sStage, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($oFiles as $oFile) {
            $oFile->isDir() ? rmdir($oFile->getPathname()) : unlink($oFile->getPathname());
        }
        rmdir($sStage);
    }
}
