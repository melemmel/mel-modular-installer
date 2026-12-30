<?php

namespace Mel\ModularInstaller\Tests;

use Illuminate\Filesystem\Filesystem;
use Mel\ModularInstaller\ModularServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected string $tempModulesPath;

    protected function setUp(): void
    {
        $this->tempModulesPath = sys_get_temp_dir()
            . DIRECTORY_SEPARATOR
            . 'mel-modular-installer-'
            . bin2hex(random_bytes(6));

        parent::setUp();
    }

    protected function tearDown(): void
    {
        $files = new Filesystem();

        if (isset($this->tempModulesPath) && $files->isDirectory($this->tempModulesPath)) {
            $files->deleteDirectory($this->tempModulesPath);
        }

        if ($this->app !== null) {
            $publishedConfig = config_path('modular.php');
            if ($files->isFile($publishedConfig)) {
                $files->delete($publishedConfig);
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
        $app['config']->set('app.key', 'base64:' . base64_encode(str_repeat('a', 32)));
        $app['config']->set('modular.modules_path', $this->tempModulesPath);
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
