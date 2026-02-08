<?php

declare(strict_types=1);

$finder = \PhpCsFixer\Finder::create()
    ->in(__DIR__ . '/src')
    ->in(__DIR__ . '/tests');

return (new \PhpCsFixer\Config())
    ->setParallelConfig(new \PhpCsFixer\Runner\Parallel\ParallelConfig(4))
    ->setRules([
        '@PSR12' => true,
        'declare_strict_types' => true,
        'final_class' => true,
        'phpdoc_readonly_class_comment_to_keyword' => true,
        'no_redundant_readonly_property' => true,
        'array_syntax' => ['syntax' => 'short'],
        'no_unused_imports' => true,
        'ordered_imports' => true,
        'single_quote' => true,
        'trailing_comma_in_multiline' => true,
        'static_lambda' => false,
    ])
    ->setFinder($finder)
    ->setRiskyAllowed(true)
    ->setCacheFile('.php-cs-fixer.cache');
