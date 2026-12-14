<?php

declare(strict_types=1);

$finder = PhpCsFixer\Finder::create()
    ->in([
        __DIR__ . '/packages/framework/src',
        __DIR__ . '/packages/cli/src',
        __DIR__ . '/packages/appskeleton/app',
        __DIR__ . '/packages/appskeleton/bootstrap',
        __DIR__ . '/packages/appskeleton/config',
        __DIR__ . '/packages/appskeleton/public',
        __DIR__ . '/tests',
    ])
    ->name('*.php')
    ->ignoreVCSIgnored(true);

return (new PhpCsFixer\Config())
    ->setRiskyAllowed(true)
    ->setRules([
        '@PSR12' => true,
        'declare_strict_types' => true,
        'array_syntax' => ['syntax' => 'short'],
        'ordered_imports' => ['sort_algorithm' => 'alpha'],
        'no_unused_imports' => true,
        'single_quote' => true,
        'trailing_comma_in_multiline' => ['elements' => ['arrays', 'arguments', 'parameters']],
    ])
    ->setFinder($finder);
