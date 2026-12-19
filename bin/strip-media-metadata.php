#!/usr/bin/env php
<?php

/**
 * Remove location and camera details from files already in content/media/.
 *
 * Uploads are cleaned as they arrive from 1.72.0 on. This does the same for
 * everything stored before that. The pictures are not re-encoded, so there is
 * no loss of quality, and a file with nothing to remove is left untouched.
 *
 * Usage:
 *   php bin/strip-media-metadata.php            Report what would change.
 *   php bin/strip-media-metadata.php --force    Change it. There is no undo.
 *
 * Run it as the web server's user, like every script here that opens the
 * database. No rebuild is needed: the pages and the addresses stay the same.
 */

declare(strict_types=1);

define('CMS_ROOT', dirname(__DIR__));

require CMS_ROOT . '/vendor/autoload.php';

use CMS\Database;
use CMS\MediaMetadata;

$force    = in_array('--force', $argv, true);
$config   = require CMS_ROOT . '/config.php';
$mediaDir = rtrim($config['paths']['content'], '/\\') . '/media';

if (!is_dir($mediaDir)) {
    fwrite(STDERR, "Error: media directory not found at {$mediaDir}\n");
    exit(1);
}

$db      = new Database($config['paths']['data'] . '/cms.db');
$finfo   = new finfo(FILEINFO_MIME_TYPE);
$changed = 0;
$failed  = 0;

foreach (scandir($mediaDir) ?: [] as $name) {
    $path = $mediaDir . '/' . $name;
    if ($name[0] === '.' || !is_file($path)) {
        continue;
    }

    // Without --force the work happens on a copy, so the report is what the
    // real run will do and not a guess at it.
    $target = $path;
    if (!$force) {
        $target = (string) tempnam(sys_get_temp_dir(), 'cms_strip_');
        copy($path, $target);
    }

    try {
        if (MediaMetadata::strip($target, (string) $finfo->file($path))) {
            $changed++;
            echo ($force ? '  cleaned      ' : '  would clean  ') . $name . "\n";
            if ($force) {
                clearstatcache(true, $path);
                $db->update('media', ['size' => (int) filesize($path)], 'filename = :name', ['name' => $name]);
            }
        }
    } catch (RuntimeException $e) {
        $failed++;
        echo "  FAILED       {$name}: {$e->getMessage()}\n";
    } finally {
        if (!$force) {
            @unlink($target);
        }
    }
}

if ($changed === 0) {
    echo "Nothing to clean.\n";
} else {
    echo $force ? "\n{$changed} file(s) cleaned.\n" : "\n{$changed} file(s) to clean. Run again with --force to do it.\n";
}
if ($failed > 0) {
    echo "{$failed} file(s) could not be read and were left as they were.\n";
    exit(1);
}
