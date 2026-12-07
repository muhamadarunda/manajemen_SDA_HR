<?php

/**
 * Vercel Serverless PHP Entry Point for Laravel.
 * Ensures writable temporary directories exist on Vercel's read-only filesystem
 * before forwarding requests to Laravel's public/index.php.
 */

if (isset($_ENV['VERCEL']) || isset($_SERVER['VERCEL'])) {
    $tmpDirs = [
        '/tmp/storage/framework/views',
        '/tmp/storage/framework/cache/data',
        '/tmp/storage/framework/sessions',
        '/tmp/storage/logs',
    ];

    foreach ($tmpDirs as $dir) {
        if (! is_dir($dir)) {
            @mkdir($dir, 0777, true);
        }
    }
}

require __DIR__ . '/../public/index.php';
