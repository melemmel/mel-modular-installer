<?php

namespace Mel\ModularInstaller;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use JsonException;
use Mel\ModularInstaller\Exceptions\InvalidManifestException;
use Mel\ModularInstaller\Exceptions\InvalidModuleNameException;
use Mel\ModularInstaller\Exceptions\ModuleAlreadyExistsException;
use Mel\ModularInstaller\Exceptions\ModuleNotFoundException;
use Mel\ModularInstaller\Support\Module;
use Mel\ModularInstaller\Support\ModuleNameValidator;
use Mel\ModularInstaller\Support\StubRenderer;

class ModuleManager
{
    /**
     * Built-in sample modules available via `mel:sample`.
     *
     * @var array<string, array{folder: string, description: string}>
     */
    public const AVAILABLE_SAMPLES = [
        'auth' => [
            'folder' => 'Auth',
            'description' => 'Authentication module (login, register, logout, /me API + Mel Bootstrap login/register pages + TypeScript client)',
        ],
        'rbac' => [
            'folder' => 'Rbac',
            'description' => 'Role-Based Access Control module (roles, permissions, middleware, gates + Mel Bootstrap UI + TypeScript client)',
        ],
        'users' => [
            'folder' => 'Users',
            'description' => 'Users management module (CRUD API, Services, Requests, Resources, Policy + Mel Bootstrap UI + TypeScript client)',
        ],
    ];

    /**
     * @var array<string, string>
     */
    private array $errors = [];

    private StubRenderer $stubs;

    private string $stubsPath;

    private string $packageRoot;

    public function __construct(
        private readonly Application $app,
        private readonly Filesystem $files,
        ?string $stubsPath = null,
    ) {
        $this->packageRoot = dirname(__DIR__);
        $this->stubsPath = $stubsPath ?? $this->packageRoot . DIRECTORY_SEPARATOR . 'stubs';
        $this->stubs = new StubRenderer($this->files, $this->stubsPath);
    }

    public function modulesPath(): string
    {
        $configured = (string) $this->app['config']->get('modular.modules_path', base_path('modules'));

        return rtrim($configured, '/\\');
    }

    public function frontendViewsPath(): string
    {
        $configured = (string) $this->app['config']->get('modular.frontend_views_path', resource_path('views/modules'));

        return rtrim($configured, '/\\');
    }

    public function frontendTsPath(): string
    {
        $configured = (string) $this->app['config']->get(
            'modular.frontend_ts_path',
            $this->app['config']->get('modular.frontend_js_path', resource_path('js/modules'))
        );

        return rtrim($configured, '/\\');
    }

    public function adminViewsPath(): string
    {
        $configured = (string) $this->app['config']->get('modular.admin_views_path', resource_path('views/mel-admin'));

        return rtrim($configured, '/\\');
    }

    public function adminComponentsPath(): string
    {
        $configured = (string) $this->app['config']->get('modular.admin_components_path', resource_path('views/components/mel'));

        return rtrim($configured, '/\\');
    }

    public function frontendCssPath(): string
    {
        $configured = (string) $this->app['config']->get('modular.frontend_css_path', resource_path('css'));

        return rtrim($configured, '/\\');
    }

    public function frontendJsRootPath(): string
    {
        $configured = (string) $this->app['config']->get('modular.frontend_js_root_path', resource_path('js'));

        return rtrim($configured, '/\\');
    }

    public function skillsPath(): string
    {
        $configured = (string) $this->app['config']->get('modular.skills_path', base_path('.agents/skills'));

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
            if (
                strcasecmp($module->name, $name) === 0
                || strcasecmp($module->slug(), $name) === 0
                || strcasecmp(basename($module->path), $name) === 0
            ) {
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

        $studly = Str::studly(str_replace('-', '_', $name));
        $slug = Str::kebab($studly);

        foreach ($this->files->directories($modulesPath) as $directory) {
            $folder = basename($directory);
            if (
                strcasecmp($folder, $name) === 0
                || strcasecmp($folder, $studly) === 0
                || strcasecmp($folder, $slug) === 0
            ) {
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

        $slug = $data['slug'] ?? Str::kebab($name);
        if (! is_string($slug) || trim($slug) === '') {
            throw new InvalidManifestException("Module manifest [{$manifestPath}] has an invalid 'slug' field.");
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

        $enabled = $this->applyConfigEnabledOverride($name, $slug, $enabled);

        return new Module(
            name: $name,
            slug: $slug,
            description: $description,
            version: $version,
            enabled: $enabled,
            provider: $provider,
            dependencies: $dependencies,
            path: dirname($manifestPath),
            manifestPath: $manifestPath,
        );
    }

    public function create(string $inputName, ?string $description = null): Module
    {
        $normalized = ModuleNameValidator::normalize($inputName);
        $name = $normalized['name'];
        $slug = $normalized['slug'];

        if ($this->exists($name)) {
            throw new ModuleAlreadyExistsException("Module [{$name}] already exists.");
        }

        $modulesPath = $this->modulesPath();
        $this->files->ensureDirectoryExists($modulesPath);

        // StudlyCase module folder directly inside lowercase modules/ (e.g. modules/Users)
        $modulePath = $modulesPath . DIRECTORY_SEPARATOR . $name;
        $namespace = $this->moduleNamespace();
        $singular = Str::singular($name);
        $providerClass = "{$namespace}\\{$name}\\Providers\\{$name}ServiceProvider";

        $backendDirectories = [
            'Controllers/Api',
            'Controllers/Web',
            'Database/Factories',
            'Database/Migrations',
            'Database/Seeders',
            'Middleware',
            'Models',
            'Policies',
            'Providers',
            'Requests',
            'Resources',
            'Routes',
            'Services',
        ];

        foreach ($backendDirectories as $directory) {
            $this->files->ensureDirectoryExists(
                $modulePath . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $directory)
            );
        }

        $gitkeepDirectories = [
            'Database/Factories',
            'Database/Migrations',
            'Middleware',
            'Models',
            'Policies',
        ];

        foreach ($gitkeepDirectories as $directory) {
            $this->files->put(
                $modulePath . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $directory) . DIRECTORY_SEPARATOR . '.gitkeep',
                ''
            );
        }

        $replacements = [
            'name' => $name,
            'singular' => $singular,
            'slug' => $slug,
            'namespace' => $namespace,
            'api_prefix' => trim((string) $this->app['config']->get('modular.api_prefix', 'api/v1'), '/'),
            'description' => $description ?? "{$name} module",
            'provider_json' => str_replace('\\', '\\\\', $providerClass),
        ];

        $backendFiles = [
            "Controllers/Api/{$singular}Controller.php" => 'ApiController.stub',
            "Controllers/Web/{$singular}PageController.php" => 'WebController.stub',
            "Requests/Store{$singular}Request.php" => 'StoreRequest.stub',
            "Resources/{$singular}Resource.php" => 'Resource.stub',
            "Services/{$singular}Service.php" => 'Service.stub',
            "Providers/{$name}ServiceProvider.php" => 'ModuleServiceProvider.stub',
            "Database/Seeders/{$name}ModuleSeeder.php" => 'Seeder.stub',
            'Routes/api.php' => 'routes-api.stub',
            'Routes/web.php' => 'routes-web.stub',
            'module.json' => 'module.json.stub',
        ];

        foreach ($backendFiles as $relativeTarget => $stub) {
            $targetPath = $modulePath . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativeTarget);
            $this->files->put($targetPath, $this->stubs->render($stub, $replacements));
        }

        // TypeScript + Mel Bootstrap Blade frontend inside Laravel's default resources/ directory
        $this->ensureSharedTypeScriptHttpClient();

        $frontendViewDir = $this->frontendViewsPath() . DIRECTORY_SEPARATOR . $slug;
        $frontendTsModuleDir = $this->frontendTsPath() . DIRECTORY_SEPARATOR . $slug;

        $this->files->ensureDirectoryExists($frontendViewDir);
        $this->files->ensureDirectoryExists($frontendTsModuleDir);

        $this->files->put(
            $frontendViewDir . DIRECTORY_SEPARATOR . 'index.blade.php',
            $this->stubs->render('view-index.stub', $replacements)
        );

        $this->files->put(
            $frontendTsModuleDir . DIRECTORY_SEPARATOR . 'types.ts',
            $this->stubs->render('frontend-ts-types.stub', $replacements)
        );

        $this->files->put(
            $frontendTsModuleDir . DIRECTORY_SEPARATOR . 'api.ts',
            $this->stubs->render('frontend-ts-api.stub', $replacements)
        );

        $this->files->put(
            $frontendTsModuleDir . DIRECTORY_SEPARATOR . 'index.ts',
            $this->stubs->render('frontend-ts-index.stub', $replacements)
        );

        return $this->parseManifest($modulePath . DIRECTORY_SEPARATOR . 'module.json');
    }

    /**
     * Install a built-in sample module ("auth", "rbac", or "users") into modules/{StudlyName}/.
     */
    public function installSample(string $preset, bool $force = false): Module
    {
        $key = strtolower(trim($preset));

        if (! array_key_exists($key, self::AVAILABLE_SAMPLES)) {
            $available = implode(', ', array_keys(self::AVAILABLE_SAMPLES));
            throw new InvalidModuleNameException(
                "Unknown sample module [{$preset}]. Available samples: {$available}."
            );
        }

        $folderName = self::AVAILABLE_SAMPLES[$key]['folder'];

        $sampleStubRoot = $this->stubsPath
            . DIRECTORY_SEPARATOR . 'samples'
            . DIRECTORY_SEPARATOR . $key;

        if (! $this->files->isDirectory($sampleStubRoot)) {
            throw new ModuleNotFoundException("Sample template directory not found for [{$key}].");
        }

        $modulesPath = $this->modulesPath();
        $targetPath = $modulesPath . DIRECTORY_SEPARATOR . $folderName;

        if ($this->files->isDirectory($targetPath) && ! $force) {
            throw new ModuleAlreadyExistsException(
                "Module [{$folderName}] already exists. Re-run with --force to overwrite."
            );
        }

        if ($force && $this->files->isDirectory($targetPath)) {
            $this->files->deleteDirectory($targetPath);
        }

        $this->files->ensureDirectoryExists($targetPath);

        $namespace = $this->moduleNamespace();
        $replacements = [
            'namespace' => $namespace,
            'namespace_json' => str_replace('\\', '\\\\', $namespace),
            'api_prefix' => trim((string) $this->app['config']->get('modular.api_prefix', 'api/v1'), '/'),
        ];

        // 1. Copy backend module files directly into modules/{StudlyName}/
        foreach ($this->files->allFiles($sampleStubRoot, true) as $file) {
            $relativePath = $file->getRelativePathname();
            $normalizedRelative = str_replace('\\', '/', $relativePath);

            if (str_starts_with($normalizedRelative, 'frontend/')) {
                continue;
            }

            $targetRelative = str_ends_with($relativePath, '.stub')
                ? substr($relativePath, 0, -5)
                : $relativePath;

            $destination = $targetPath . DIRECTORY_SEPARATOR . $targetRelative;
            $this->files->ensureDirectoryExists(dirname($destination));

            $this->files->put(
                $destination,
                $this->replacePlaceholders($this->files->get($file->getPathname()), $replacements)
            );
        }

        // 2. Ensure shared TypeScript HTTP client exists
        $this->ensureSharedTypeScriptHttpClient($force);

        // 3. Copy frontend Blade views into resources/views/modules/{slug}/
        $frontendViewsStubDir = $sampleStubRoot . DIRECTORY_SEPARATOR . 'frontend' . DIRECTORY_SEPARATOR . 'views';
        if ($this->files->isDirectory($frontendViewsStubDir)) {
            $targetViewDir = $this->frontendViewsPath() . DIRECTORY_SEPARATOR . $key;
            $this->files->ensureDirectoryExists($targetViewDir);

            foreach ($this->files->allFiles($frontendViewsStubDir, true) as $file) {
                $relative = $file->getRelativePathname();
                $targetRelative = str_ends_with($relative, '.stub') ? substr($relative, 0, -5) : $relative;
                $destination = $targetViewDir . DIRECTORY_SEPARATOR . $targetRelative;
                $this->files->ensureDirectoryExists(dirname($destination));

                $this->files->put(
                    $destination,
                    $this->replacePlaceholders($this->files->get($file->getPathname()), $replacements)
                );
            }
        }

        // 4. Copy TypeScript frontend files into resources/js/modules/{slug}/
        $frontendTsStubDir = $sampleStubRoot . DIRECTORY_SEPARATOR . 'frontend' . DIRECTORY_SEPARATOR . 'ts';
        if ($this->files->isDirectory($frontendTsStubDir)) {
            $targetTsDir = $this->frontendTsPath() . DIRECTORY_SEPARATOR . $key;
            $this->files->ensureDirectoryExists($targetTsDir);

            foreach ($this->files->allFiles($frontendTsStubDir, true) as $file) {
                $relative = $file->getRelativePathname();
                $targetRelative = str_ends_with($relative, '.stub') ? substr($relative, 0, -5) : $relative;
                $destination = $targetTsDir . DIRECTORY_SEPARATOR . $targetRelative;
                $this->files->ensureDirectoryExists(dirname($destination));

                $this->files->put(
                    $destination,
                    $this->replacePlaceholders($this->files->get($file->getPathname()), $replacements)
                );
            }
        }

        return $this->parseManifest($targetPath . DIRECTORY_SEPARATOR . 'module.json');
    }

    /**
     * Install the ready-made Mel Bootstrap Admin Dashboard theme, Blade components,
     * TypeScript controller, and Dashboard + Components showcase pages into resources/.
     *
     * @return array<int, string>
     */
    public function installAdminDashboard(bool $force = false): array
    {
        $adminStubRoot = $this->stubsPath . DIRECTORY_SEPARATOR . 'admin';
        $installedFiles = [];

        if (! $this->files->isDirectory($adminStubRoot)) {
            throw new ModuleNotFoundException("Mel Bootstrap Admin Dashboard stubs not found at [{$adminStubRoot}].");
        }

        $replacements = [
            'api_prefix' => trim((string) $this->app['config']->get('modular.api_prefix', 'api/v1'), '/'),
        ];

        $mapping = [
            'components' => $this->adminComponentsPath(),
            'views' => $this->adminViewsPath(),
            'css' => $this->frontendCssPath(),
            'ts' => $this->frontendJsRootPath(),
        ];

        foreach ($mapping as $stubSubdir => $destinationRoot) {
            $sourceDir = $adminStubRoot . DIRECTORY_SEPARATOR . $stubSubdir;
            if (! $this->files->isDirectory($sourceDir)) {
                continue;
            }

            $this->files->ensureDirectoryExists($destinationRoot);

            foreach ($this->files->allFiles($sourceDir, true) as $file) {
                $relative = $file->getRelativePathname();
                $targetRelative = str_ends_with($relative, '.stub') ? substr($relative, 0, -5) : $relative;
                $destination = $destinationRoot . DIRECTORY_SEPARATOR . $targetRelative;

                if ($this->files->isFile($destination) && ! $force) {
                    continue;
                }

                $this->files->ensureDirectoryExists(dirname($destination));
                $this->files->put(
                    $destination,
                    $this->replacePlaceholders($this->files->get($file->getPathname()), $replacements)
                );

                $installedFiles[] = $destination;
            }
        }

        $this->ensureSharedTypeScriptHttpClient($force);

        return $installedFiles;
    }

    /**
     * Publish bundled AI agent skills (Laravel Modular Monolith, Mel Bootstrap Admin,
     * and Bootstrap skills) into the application's .agents/skills/ directory.
     *
     * @return array<int, string>
     */
    public function installSkills(bool $force = false): array
    {
        $sourceSkillsRoot = $this->packageRoot
            . DIRECTORY_SEPARATOR . '.agents'
            . DIRECTORY_SEPARATOR . 'skills';

        if (! $this->files->isDirectory($sourceSkillsRoot)) {
            return [];
        }

        $targetSkillsRoot = $this->skillsPath();
        $this->files->ensureDirectoryExists($targetSkillsRoot);

        $installed = [];

        foreach ($this->files->directories($sourceSkillsRoot) as $skillDir) {
            $skillName = basename($skillDir);
            $destinationDir = $targetSkillsRoot . DIRECTORY_SEPARATOR . $skillName;

            if ($this->files->isDirectory($destinationDir) && ! $force) {
                continue;
            }

            if ($force && $this->files->isDirectory($destinationDir)) {
                $this->files->deleteDirectory($destinationDir);
            }

            $this->files->copyDirectory($skillDir, $destinationDir);
            $installed[] = $skillName;
        }

        sort($installed);

        return $installed;
    }

    /**
     * Ensure the shared TypeScript HTTP helper exists in resources/js/modules/shared/http.ts.
     */
    public function ensureSharedTypeScriptHttpClient(bool $force = false): void
    {
        $sharedDir = $this->frontendTsPath() . DIRECTORY_SEPARATOR . 'shared';
        $httpPath = $sharedDir . DIRECTORY_SEPARATOR . 'http.ts';

        if ($this->files->isFile($httpPath) && ! $force) {
            return;
        }

        $this->files->ensureDirectoryExists($sharedDir);
        $this->files->put($httpPath, $this->stubs->render('frontend-ts-http.stub', [
            'api_prefix' => trim((string) $this->app['config']->get('modular.api_prefix', 'api/v1'), '/'),
        ]));
    }

    /**
     * Resolve the default non-conflicting seeder class for a module if it exists.
     */
    public function seederClassFor(Module $module): ?string
    {
        $seederClass = $this->moduleNamespace() . '\\' . $module->name . '\\Database\\Seeders\\' . $module->name . 'ModuleSeeder';

        return class_exists($seederClass) ? $seederClass : null;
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

    /**
     * @param  array<string, string>  $replacements
     */
    private function replacePlaceholders(string $contents, array $replacements): string
    {
        foreach ($replacements as $placeholder => $value) {
            $contents = str_replace('{{ ' . $placeholder . ' }}', $value, $contents);
        }

        return $contents;
    }

    private function locateManifestPath(string $name): ?string
    {
        $modulesPath = $this->modulesPath();

        if (! $this->files->isDirectory($modulesPath)) {
            return null;
        }

        $studly = Str::studly(str_replace('-', '_', $name));
        $slugCandidate = Str::kebab($studly);

        foreach ($this->files->directories($modulesPath) as $directory) {
            $manifestPath = $directory . DIRECTORY_SEPARATOR . 'module.json';

            if (! $this->files->isFile($manifestPath)) {
                continue;
            }

            $folder = basename($directory);
            if (
                strcasecmp($folder, $name) === 0
                || strcasecmp($folder, $studly) === 0
                || strcasecmp($folder, $slugCandidate) === 0
            ) {
                return $manifestPath;
            }

            try {
                $module = $this->parseManifest($manifestPath);
                if (strcasecmp($module->name, $name) === 0 || strcasecmp($module->slug(), $name) === 0) {
                    return $manifestPath;
                }
            } catch (InvalidManifestException) {
                // Keep scanning other folders.
            }
        }

        return null;
    }

    private function applyConfigEnabledOverride(string $name, string $slug, bool $manifestEnabled): bool
    {
        $overrides = $this->app['config']->get('modular.modules', []);

        if (! is_array($overrides)) {
            return $manifestEnabled;
        }

        $override = null;
        if (array_key_exists($name, $overrides)) {
            $override = $overrides[$name];
        } elseif (array_key_exists($slug, $overrides)) {
            $override = $overrides[$slug];
        } else {
            return $manifestEnabled;
        }

        if (is_bool($override)) {
            return $override;
        }

        if (is_array($override) && array_key_exists('enabled', $override) && is_bool($override['enabled'])) {
            return $override['enabled'];
        }

        return $manifestEnabled;
    }
}
