<?php

namespace Mel\ModularInstaller;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use JsonException;
use Mel\ModularInstaller\Exceptions\InvalidManifestException;
use Mel\ModularInstaller\Exceptions\ModuleAlreadyExistsException;
use Mel\ModularInstaller\Exceptions\ModuleNotFoundException;
use Mel\ModularInstaller\Support\Module;
use Mel\ModularInstaller\Support\ModuleNameValidator;
use Mel\ModularInstaller\Support\StubRenderer;

class ModuleManager
{
    /**
     * @var array<string, string>
     */
    private array $errors = [];

    private StubRenderer $stubs;

    public function __construct(
        private readonly Application $app,
        private readonly Filesystem $files,
        ?string $stubsPath = null,
    ) {
        $this->stubs = new StubRenderer(
            $this->files,
            $stubsPath ?? dirname(__DIR__) . DIRECTORY_SEPARATOR . 'stubs'
        );
    }

    public function modulesPath(): string
    {
        $configured = (string) $this->app['config']->get('modular.modules_path', base_path('Modules'));

        return rtrim($configured, '/\\');
    }

    public function moduleNamespace(): string
    {
        $configured = (string) $this->app['config']->get('modular.namespace', 'Modules');

        return trim($configured, '\\');
    }

    public function autoDiscoverEnabled(): bool
    {
        return (bool) $this->app['config']->get('modular.auto_discover', true);
    }

    /**
     * @return array<string, string>
     */
    public function errors(): array
    {
        return $this->errors;
    }

    /**
     * Discover all valid modules under the configured modules directory.
     *
     * @return array<string, Module>
     */
    public function discover(bool $strict = false): array
    {
        $this->errors = [];
        $modulesPath = $this->modulesPath();

        if (! $this->files->isDirectory($modulesPath)) {
            return [];
        }

        $directories = $this->files->directories($modulesPath);
        sort($directories);

        $modules = [];

        foreach ($directories as $directory) {
            $manifestPath = $directory . DIRECTORY_SEPARATOR . 'module.json';

            if (! $this->files->isFile($manifestPath)) {
                continue;
            }

            try {
                $module = $this->parseManifest($manifestPath);
                $modules[$module->name] = $module;
            } catch (InvalidManifestException $exception) {
                $folderName = basename($directory);
                $this->errors[$folderName] = $exception->getMessage();

                if ($strict) {
                    throw $exception;
                }
            }
        }

        return $modules;
    }

    /**
     * @return array<string, Module>
     */
    public function enabled(bool $strict = false): array
    {
        return array_filter(
            $this->discover($strict),
            static fn (Module $module): bool => $module->enabled
        );
    }

    public function find(string $name): ?Module
    {
        $modules = $this->discover();

        if (isset($modules[$name])) {
            return $modules[$name];
        }

        foreach ($modules as $module) {
            if (strcasecmp($module->name, $name) === 0) {
                return $module;
            }
        }

        return null;
    }

    public function exists(string $name): bool
    {
        $modulesPath = $this->modulesPath();

        if (! $this->files->isDirectory($modulesPath)) {
            return false;
        }

        foreach ($this->files->directories($modulesPath) as $directory) {
            if (strcasecmp(basename($directory), $name) === 0) {
                return true;
            }
        }

        return false;
    }

    public function parseManifest(string $manifestPath): Module
    {
        if (! $this->files->isFile($manifestPath)) {
            throw new InvalidManifestException("Module manifest not found at [{$manifestPath}].");
        }

        $raw = $this->files->get($manifestPath);

        try {
            $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new InvalidManifestException(
                "Malformed JSON in module manifest [{$manifestPath}]: {$exception->getMessage()}",
                previous: $exception
            );
        }

        if (! is_array($data) || array_is_list($data)) {
            throw new InvalidManifestException("Module manifest [{$manifestPath}] must decode to a JSON object.");
        }

        $name = $data['name'] ?? null;
        if (! is_string($name) || trim($name) === '') {
            throw new InvalidManifestException("Module manifest [{$manifestPath}] is missing a valid 'name' field.");
        }

        $provider = $data['provider'] ?? null;
        if (! is_string($provider) || trim($provider) === '') {
            throw new InvalidManifestException("Module manifest [{$manifestPath}] is missing a valid 'provider' field.");
        }

        $description = $data['description'] ?? '';
        if (! is_string($description)) {
            throw new InvalidManifestException("Module manifest [{$manifestPath}] has an invalid 'description' field.");
        }

        $version = $data['version'] ?? '1.0.0';
        if (! is_string($version) || trim($version) === '') {
            throw new InvalidManifestException("Module manifest [{$manifestPath}] has an invalid 'version' field.");
        }

        $enabled = $data['enabled'] ?? true;
        if (! is_bool($enabled)) {
            throw new InvalidManifestException("Module manifest [{$manifestPath}] has a non-boolean 'enabled' field.");
        }

        $dependencies = $data['dependencies'] ?? [];
        if (! is_array($dependencies) || ! array_is_list($dependencies)) {
            throw new InvalidManifestException("Module manifest [{$manifestPath}] has an invalid 'dependencies' field.");
        }

        foreach ($dependencies as $dependency) {
            if (! is_string($dependency) || trim($dependency) === '') {
                throw new InvalidManifestException("Module manifest [{$manifestPath}] contains an invalid dependency entry.");
            }
        }

        $enabled = $this->applyConfigEnabledOverride($name, $enabled);

        return new Module(
            name: $name,
            description: $description,
            version: $version,
            enabled: $enabled,
            provider: $provider,
            dependencies: $dependencies,
            path: dirname($manifestPath),
            manifestPath: $manifestPath,
        );
    }

    public function create(string $name, ?string $description = null): Module
    {
        ModuleNameValidator::validate($name);

        if ($this->exists($name)) {
            throw new ModuleAlreadyExistsException("Module [{$name}] already exists.");
        }

        $modulesPath = $this->modulesPath();
        $this->files->ensureDirectoryExists($modulesPath);

        $modulePath = $modulesPath . DIRECTORY_SEPARATOR . $name;
        $namespace = $this->moduleNamespace();
        $slug = Str::kebab($name);
        $providerClass = "{$namespace}\\{$name}\\Providers\\ModuleServiceProvider";

        $directories = [
            'Database/Migrations',
            'Database/Seeders',
            'Controllers',
            'Models',
            'Providers',
            'Resources/Views',
            'Routes',
        ];

        foreach ($directories as $directory) {
            $this->files->ensureDirectoryExists($modulePath . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $directory));
        }

        $gitkeepDirectories = [
            'Database/Migrations',
            'Database/Seeders',
            'Models',
            'Resources/Views',
        ];

        foreach ($gitkeepDirectories as $directory) {
            $this->files->put(
                $modulePath . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $directory) . DIRECTORY_SEPARATOR . '.gitkeep',
                ''
            );
        }

        $replacements = [
            'name' => $name,
            'slug' => $slug,
            'namespace' => $namespace,
            'description' => $description ?? "{$name} module",
            'provider_json' => str_replace('\\', '\\\\', $providerClass),
        ];

        $filesToGenerate = [
            'Controllers/ModuleController.php' => 'ModuleController.stub',
            'Providers/ModuleServiceProvider.php' => 'ModuleServiceProvider.stub',
            'Routes/web.php' => 'routes-web.stub',
            'Routes/api.php' => 'routes-api.stub',
            'module.json' => 'module.json.stub',
        ];

        foreach ($filesToGenerate as $relativeTarget => $stub) {
            $targetPath = $modulePath . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativeTarget);
            $this->files->put($targetPath, $this->stubs->render($stub, $replacements));
        }

        return $this->parseManifest($modulePath . DIRECTORY_SEPARATOR . 'module.json');
    }

    public function enable(string $name): Module
    {
        return $this->setEnabled($name, true);
    }

    public function disable(string $name): Module
    {
        return $this->setEnabled($name, false);
    }

    public function setEnabled(string $name, bool $enabled): Module
    {
        $manifestPath = $this->locateManifestPath($name);

        if ($manifestPath === null) {
            throw new ModuleNotFoundException("Module [{$name}] was not found.");
        }

        // Validate manifest before modifying it.
        $this->parseManifest($manifestPath);

        /** @var array<string, mixed> $rawData */
        $rawData = json_decode($this->files->get($manifestPath), true, 512, JSON_THROW_ON_ERROR);
        $rawData['enabled'] = $enabled;

        $encoded = json_encode($rawData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $this->files->put($manifestPath, $encoded . "\n");

        return $this->parseManifest($manifestPath);
    }

    /**
     * Register service providers for all discovered enabled modules.
     *
     * @return array<int, Module>
     */
    public function registerProviders(): array
    {
        $registered = [];

        foreach ($this->enabled() as $module) {
            if (! class_exists($module->provider)) {
                continue;
            }

            $this->app->register($module->provider);
            $registered[] = $module;
        }

        return $registered;
    }

    private function locateManifestPath(string $name): ?string
    {
        $modulesPath = $this->modulesPath();

        if (! $this->files->isDirectory($modulesPath)) {
            return null;
        }

        foreach ($this->files->directories($modulesPath) as $directory) {
            $manifestPath = $directory . DIRECTORY_SEPARATOR . 'module.json';

            if (! $this->files->isFile($manifestPath)) {
                continue;
            }

            if (strcasecmp(basename($directory), $name) === 0) {
                return $manifestPath;
            }

            try {
                $module = $this->parseManifest($manifestPath);
                if (strcasecmp($module->name, $name) === 0) {
                    return $manifestPath;
                }
            } catch (InvalidManifestException) {
                // Keep scanning other folders.
            }
        }

        return null;
    }

    private function applyConfigEnabledOverride(string $name, bool $manifestEnabled): bool
    {
        $overrides = $this->app['config']->get('modular.modules', []);

        if (! is_array($overrides) || ! array_key_exists($name, $overrides)) {
            return $manifestEnabled;
        }

        $override = $overrides[$name];

        if (is_bool($override)) {
            return $override;
        }

        if (is_array($override) && array_key_exists('enabled', $override) && is_bool($override['enabled'])) {
            return $override['enabled'];
        }

        return $manifestEnabled;
    }
}
