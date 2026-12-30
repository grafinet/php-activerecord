<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;

return RectorConfig::configure()
    ->withPaths([
        __DIR__ . '/lib',
        __DIR__ . '/src',
        __DIR__ . '/test',
    ])
    ->withPhpSets(
        php84: true,
    )
    ->withTypeCoverageLevel(0)
    ->withPreparedSets(
        deadCode: true,
    )
    ->withCodeQualityLevel(5)
    ->withSkip([
        \Rector\Php55\Rector\String_\StringClassNameToClassConstantRector::class,
    ])
;
