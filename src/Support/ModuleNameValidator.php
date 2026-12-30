<?php

namespace Mel\ModularInstaller\Support;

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

    public static function validate(string $name): void
    {
        if ($name === '' || ! preg_match('/^[A-Z][A-Za-z0-9]*$/', $name)) {
            throw new InvalidModuleNameException(
                "Invalid module name [{$name}]. Module names must be StudlyCase alphanumeric starting with an uppercase letter (for example, Users)."
            );
        }

        if (in_array(strtolower($name), self::RESERVED_KEYWORDS, true)) {
            throw new InvalidModuleNameException(
                "Invalid module name [{$name}]. PHP reserved keywords cannot be used as module names."
            );
        }
    }
}
