<?php

namespace Mel\ModularInstaller\Support;

use Illuminate\Support\Str;

readonly class Module
{
    /**
     * @param  array<int, string>  $dependencies
     */
    public function __construct(
        public string $name,
        public string $slug,
        public string $description,
        public string $version,
        public bool $enabled,
        public string $provider,
        public array $dependencies,
        public string $path,
        public string $manifestPath,
    ) {
    }

    public function slug(): string
    {
        return $this->slug !== '' ? $this->slug : Str::kebab($this->name);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'slug' => $this->slug(),
            'description' => $this->description,
            'version' => $this->version,
            'enabled' => $this->enabled,
            'provider' => $this->provider,
            'dependencies' => $this->dependencies,
        ];
    }
}
