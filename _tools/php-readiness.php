#!/usr/bin/env php
<?php

/**
 * @author         Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright      (c) 2026, Pierre-Henry Soria and pH7Builder contributors.
 * @license        MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 */

declare(strict_types=1);

use Composer\Semver\Semver;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(1);
}

$sRoot = dirname(__DIR__);
if (!is_file($sRoot . '/_protected/vendor/autoload.php')) {
    fwrite(STDERR, "Run composer install with development tools before checking PHP readiness.\n");
    exit(1);
}
require $sRoot . '/_protected/vendor/autoload.php';
if (!class_exists(Semver::class)) {
    fwrite(STDERR, "This report needs composer/semver from the development tools.\n");
    exit(1);
}

try {
    foreach (array_slice($argv, 1) ?: ['HEAD'] as $sRef) {
        if (!preg_match('#^[a-zA-Z0-9][a-zA-Z0-9._/-]*$#D', $sRef)) {
            throw new InvalidArgumentException('Provide a Git branch, tag or commit.');
        }

        $sCommit = gitOutput(['rev-parse', '--verify', $sRef . '^{commit}']);
        printf("\n%s (%s)\n", $sRef, $sCommit);
        foreach (['application' => '', 'installer' => '_install/'] as $sProject => $sPath) {
            $aLock = json_decode(
                gitOutput(['show', $sCommit . ':' . $sPath . 'composer.lock']),
                true,
                512,
                JSON_THROW_ON_ERROR
            );
            $sRange = $aLock['platform']['php'] ?? '';
            if (!preg_match('/(?:^|\s)<\s*(\d+\.\d+)(?:\.0)?$/D', $sRange, $aMatches)) {
                throw new RuntimeException('Review the PHP ceiling in ' . $sPath . 'composer.lock.');
            }

            $sTarget = $aMatches[1] . '.0';
            printf("  %s: PHP %s · checking declared constraints for %s\n", $sProject, $sRange, $sTarget);
            reportPhpConstraints($aLock, $sTarget);
        }
    }
    echo "\nDeclared constraints only. Test both installations and the actual runtime before changing PHP support.\n";
} catch (Throwable $oException) {
    fwrite(STDERR, $oException->getMessage() . PHP_EOL);
    exit(1);
}

/** @param array<string, mixed> $aLock */
function reportPhpConstraints(array $aLock, string $sTarget): void
{
    foreach (['packages' => 'runtime', 'packages-dev' => 'development'] as $sKey => $sScope) {
        $iBlockers = 0;
        foreach ($aLock[$sKey] as $aPackage) {
            $sRequired = $aPackage['require']['php'] ?? '*';
            $sConflict = $aPackage['conflict']['php'] ?? null;
            if (!Semver::satisfies($sTarget, $sRequired)) {
                printf("    %s %s requires PHP %s\n", $aPackage['name'], $aPackage['version'], $sRequired);
                ++$iBlockers;
            } elseif ($sConflict !== null && Semver::satisfies($sTarget, $sConflict)) {
                printf("    %s %s conflicts with PHP %s\n", $aPackage['name'], $aPackage['version'], $sConflict);
                ++$iBlockers;
            }
        }
        printf("    %s: %d of %d packages block this version\n", $sScope, $iBlockers, count($aLock[$sKey]));
    }
}

/** @param list<string> $aArguments */
function gitOutput(array $aArguments): string
{
    $rProcess = proc_open(['git', ...$aArguments], [1 => ['pipe', 'w']], $aPipes, dirname(__DIR__));
    if (!is_resource($rProcess)) {
        throw new RuntimeException('Could not start Git.');
    }
    $sOutput = stream_get_contents($aPipes[1]);
    fclose($aPipes[1]);
    if (proc_close($rProcess) !== 0 || $sOutput === false || $sOutput === '') {
        throw new RuntimeException('Missing revision or lock file. Fetch the requested branches first.');
    }

    return trim($sOutput);
}
