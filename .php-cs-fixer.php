<?php

use ErickSkrauch\PhpCsFixer\Fixers;
use PhpCsFixer\Runner\Parallel\ParallelConfig;

require_once __DIR__ . '/vendor/autoload.php';

$finder = (new PhpCsFixer\Finder())
    ->in(__DIR__ . '/src')
    ->in(__DIR__ . '/lib')
    ->exclude([__DIR__ . '/tests'])
;

return (new PhpCsFixer\Config())
    ->setParallelConfig(new ParallelConfig(4, 20))
    ->registerCustomFixers(new Fixers())
    ->setRules([
        '@PER-CS2.0' => true,
        'braces_position' => [
            'functions_opening_brace' => 'next_line_unless_newline_at_signature_end',
        ],
        'cast_spaces' => [
            'space' => 'none',
        ],
        'control_structure_continuation_position' => [
            'position' => 'next_line',
        ],
        'nullable_type_declaration' => [
            'syntax' => 'union',
        ],
        'nullable_type_declaration_for_default_null_value' => true,
        "ordered_types" => [
            'sort_algorithm' => 'none',
            "null_adjustment" => "always_last",
        ],
        'phpdoc_types_order' => [
            'sort_algorithm' => 'none',
            'null_adjustment' => 'always_last',
        ],
        'single_space_after_construct' => true,
        'ErickSkrauch/line_break_after_statements' => true,
        'ErickSkrauch/multiline_if_statement_braces' => [
            'keep_on_own_line' => true,
        ],
    ])
    ->setFinder($finder)
;
