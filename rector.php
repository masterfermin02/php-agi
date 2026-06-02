<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\Php84\Rector\Class_\DeprecatedAnnotationToDeprecatedAttributeRector;

return RectorConfig::configure()
    ->withPaths([
        __DIR__.'/src',
    ])
    // The deprecated alias methods already carry an explicit
    // #[\Deprecated(message: ..., since: '2.0.0')] attribute alongside their
    // @deprecated docblock; this rule would add a second (duplicate) attribute.
    ->withSkip([
        DeprecatedAnnotationToDeprecatedAttributeRector::class,
    ])
    ->withPreparedSets(
        deadCode: true,
        codeQuality: true,
        codingStyle: true,
        typeDeclarations: true,
        privatization: true,
        naming: true,
        earlyReturn: true,
    )
    ->withPhpSets(
        php84: true
    );
