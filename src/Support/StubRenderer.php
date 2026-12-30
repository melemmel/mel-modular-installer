<?php

namespace Mel\ModularInstaller\Support;

use Illuminate\Filesystem\Filesystem;
use RuntimeException;

class StubRenderer
{
    public function __construct(
        private readonly Filesystem $files,
        private readonly string $stubsPath,
    ) {
    }

    /**
     * @param  array<string, string>  $replacements
     */
    public function render(string $stub, array $replacements): string
    {
        $path = rtrim($this->stubsPath, '/\\') . DIRECTORY_SEPARATOR . ltrim($stub, '/\\');

        if (! $this->files->isFile($path)) {
            throw new RuntimeException("Stub file not found at [{$path}].");
        }

        $contents = $this->files->get($path);

        foreach ($replacements as $key => $value) {
            $contents = str_replace('{{ ' . $key . ' }}', $value, $contents);
        }

        return $contents;
    }
}
