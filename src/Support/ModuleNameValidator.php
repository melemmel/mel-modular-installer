<?php

namespace Mel\ModularInstaller\Support;

use Illuminate\Support\Str;
use Mel\ModularInstaller\Exceptions\InvalidModuleNameException;

class ModuleNameValidator
{
    /**
     * PHP reserved keywords that cannot be used as standalone namespace segments.
     *
     * @var array<int, string>
     */
    private const RESERVED_KEYWORDS = [
        '__halt_compiler',
        'abstract',
        'and',
        'array',
        'as',
        'break',
        'callable',
        'case',
        'catch',
        'class',
        'clone',
        'const',
        'continue',
        'declare',
        'default',
        'die',
        'do',
        'echo',
        'else',
        'elseif',
        'empty',
        'enddeclare',
        'endfor',
        'endforeach',
        'endif',
        'endswitch',
        'endwhile',
        'enum',
        'eval',
        'exit',
        'extends',
        'false',
        'final',
        'finally',
        'fn',
        'for',
        'foreach',
        'function',
        'global',
        'goto',
        'if',
        'implements',
        'include',
        'include_once',
        'instanceof',
        'insteadof',
        'interface',
        'isset',
        'list',
        'match',
        'namespace',
        'new',
        'null',
        'or',
        'parent',
        'print',
        'private',
        'protected',
        'public',
        'readonly',
        'require',
        'require_once',
        'return',
        'self',
        'static',
        'switch',
        'throw',
        'trait',
        'true',
        'try',
        'unset',
        'use',
        'var',
        'while',
        'xor',
        'yield',
    ];

    /**
     * Validate a raw module name (accepts kebab-case, snake_case, lowercase, or StudlyCase)
     * and return normalized identifiers: ['name' => StudlyCase, 'slug' => lowercase-kebab].
     *
     * @return array{name: string, slug: string}
     */
    public static function normalize(string $input): array
    {
        if ($input === '' || ! preg_match('/^[A-Za-z][A-Za-z0-9]*(?:[-_][A-Za-z0-9]+)*$/', $input)) {
            throw new InvalidModuleNameException(
                "Invalid module name [{$input}]. Use letters, digits, hyphens, or underscores starting with a letter (for example, users or user-management)."
            );
        }

        $studly = Str::studly(str_replace('-', '_', $input));
        $slug = Str::kebab($studly);

        if (in_array(strtolower($studly), self::RESERVED_KEYWORDS, true)) {
            throw new InvalidModuleNameException(
                "Invalid module name [{$input}]. PHP reserved keywords cannot be used as module names."
            );
        }

        return [
            'name' => $studly,
            'slug' => $slug,
        ];
    }

    public static function validate(string $name): void
    {
        self::normalize($name);
    }
}
