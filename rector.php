<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\Set\ValueObject\LevelSetList;

return static function (RectorConfig $rectorConfig): void {
    $rectorConfig->paths([
        __DIR__ . '/src',
        __DIR__ . '/tests',
    ]);

    // Enable PHP 8.5 rules
    $rectorConfig->sets([LevelSetList::UP_TO_PHP_85]);

    // Import names and remove unused imports
    $rectorConfig->importNames();
    $rectorConfig->removeUnusedImports();

    // Skip vendor directory and config files
    $rectorConfig->skip([
        __DIR__ . '/vendor/*',
        __DIR__ . '/.env*',
        __DIR__ . '/config/packages/*.yaml',
        __DIR__ . '/config/routes/*.yaml',
    ]);
};
