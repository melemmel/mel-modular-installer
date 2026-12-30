<?php

namespace Mel\ModularInstaller\Tests;

use Illuminate\Filesystem\Filesystem;
use Mel\ModularInstaller\ModularServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected string $tempModulesPath;

    protected string $tempSkillsPath;

    protected function setUp(): void
    {
        $suffix = bin2hex(random_bytes(6));
        $this->tempModulesPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'mel-modular-installer-' . $suffix;
        $this->tempSkillsPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'mel-modular-skills-' . $suffix;

        parent::setUp();
    }

    protected function tearDown(): void
    {
        $files = new Filesystem();

        foreach ([$this->tempModulesPath ?? null, $this->tempSkillsPath ?? null] as $tempDir) {
            if ($tempDir !== null && $files->isDirectory($tempDir)) {
                $files->deleteDirectory($tempDir);
            }
        }

        if ($this->app !== null) {
            foreach ([
                config_path('modular.php'),
                resource_path('css/admin.css'),
                resource_path('js/admin.ts'),
            ] as $file) {
                if ($files->isFile($file)) {
                    $files->delete($file);
                }
            }

            foreach ([
                resource_path('views/modules'),
                resource_path('js/modules'),
                resource_path('views/admin'),
                resource_path('views/components/admin'),
            ] as $dir) {
                if ($files->isDirectory($dir)) {
                    $files->deleteDirectory($dir);
                }
            }

            $bootstrapCache = base_path('bootstrap/cache');
            if ($files->isDirectory($bootstrapCache)) {
                foreach ($files->glob($bootstrapCache . DIRECTORY_SEPARATOR . '*.php') as $cachedFile) {
                    $files->delete($cachedFile);
                }
            }
        }

        parent::tearDown();
    }

    /**
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            ModularServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.name', 'Workspace');
        $app['config']->set('app.key', 'base64:' . base64_encode(str_repeat('a', 32)));
        $app['config']->set('modular.modules_path', $this->tempModulesPath);
        $app['config']->set('modular.skills_path', $this->tempSkillsPath);
        $app['config']->set('modular.frontend_views_path', resource_path('views/modules'));
        $app['config']->set('modular.frontend_ts_path', resource_path('js/modules'));
        $app['config']->set('modular.admin_views_path', resource_path('views/admin'));
        $app['config']->set('modular.admin_components_path', resource_path('views/components/admin'));
        $app['config']->set('modular.frontend_css_path', resource_path('css'));
        $app['config']->set('modular.frontend_js_root_path', resource_path('js'));
        $app['config']->set('modular.namespace', 'Modules');
        $app['config']->set('modular.auto_discover', true);
        $app['config']->set('modular.modules', []);

        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);
    }
}
