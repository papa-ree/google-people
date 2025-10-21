<?php

namespace Nawasara\GooglePeople;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Livewire\Component as LivewireComponent;
use Livewire\Livewire;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;
use Nawasara\GooglePeople\Commands\GooglePeopleCommand;
use Nawasara\GooglePeople\Commands\GooglePeopleLoginCommand;
use Nawasara\GooglePeople\Commands\InstallGooglePeopleCommand;
use Symfony\Component\Finder\Finder;

class GooglePeopleServiceProvider extends ServiceProvider
{
    /**
     * Method register()
     * 
     * Digunakan untuk mendaftarkan service, binding, atau command
     * ke dalam service container Laravel.
     */
    public function register(): void
    {
        $this->registerCommands();
    }

    /**
     * Registrasi semua command yang dimiliki package.
     * 
     * Dengan cara ini, command bisa dipanggil melalui CLI
     */
    protected function registerCommands(): void
    {
        $commands = [
            'command.google-people:install' => InstallGooglePeopleCommand::class,
            'command.google-people:login' => GooglePeopleLoginCommand::class,
        ];

        foreach ($commands as $key => $class) {
            $this->app->bind($key, $class);
        }

        $this->commands(array_keys($commands));
    }

    /**
     * Method boot()
     * 
     * Dipanggil setelah semua service diregistrasi.
     * Digunakan untuk load resource seperti:
     * - view
     * - migration
     * - konfigurasi
     * - Livewire component
     */
    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__ . '/../routes/web.php');
        $this->registerViews();
        $this->loadMigrations();
        $this->publishConfig();
        $this->registerLivewireComponents();
    }

    /**
     * Load migration langsung dari package.
     * 
     * Dengan ini, user bisa langsung menjalankan migration
     * tanpa harus publish file ke aplikasi utama.
     */
    protected function loadMigrations(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');
    }

    protected function registerViews(): void
    {
        $this->loadViewsFrom(
            __DIR__ . '/../resources/views',
            'nawasara-google-people'
        );
    }

    /**
     * Publish file konfigurasi agar bisa diubah oleh user.
     * 
     * File config akan dipublish ke: config/nawasara-google-people.php
     */
    protected function publishConfig(): void
    {
        $this->publishes([
            __DIR__ . '/../config/nawasara-google-people.php' => config_path('nawasara-google-people.php'),
        ], 'google-people-config');
    }

    /**
     * Registrasi semua Livewire Component yang ada di folder src/Livewire.
     * 
     * Mekanisme:
     * - Cari semua file PHP di dalam folder Livewire
     * - Pastikan class tersebut adalah turunan Livewire\Component
     * - Buat alias secara otomatis dari struktur folder
     * 
     * Contoh:
     *   src/Livewire/Dashboard.php
     *     => <livewire:nawasara-google-people.dashboard />
     *
     */
    protected function registerLivewireComponents(): void
    {
        $namespace = "Nawasara\\GooglePeople\\Livewire";
        $basePath = __DIR__ . "/Livewire";

        // Jika folder Livewire tidak ada, hentikan proses
        if (!is_dir($basePath)) {
            return;
        }

        $finder = new Finder();
        $finder->files()->in($basePath)->name('*.php');

        foreach ($finder as $file) {
            $relativePathname = $file->getRelativePathname();

            // Normalisasi path (Windows/Linux)
            $nsPath = str_replace(['/', '\\'], '\\', $relativePathname);

            // Konversi ke FQCN (Fully Qualified Class Name)
            $class = $namespace . '\\' . Str::beforeLast($nsPath, '.php');

            // Skip jika class tidak ditemukan
            if (!class_exists($class)) {
                continue;
            }

            // Skip jika bukan turunan Livewire\Component
            if (!is_subclass_of($class, LivewireComponent::class)) {
                continue;
            }

            // Buat alias berdasarkan struktur folder (kebab-case)
            $withoutExt = Str::replaceLast('.php', '', $relativePathname);
            $segments = preg_split('#[\\/\\\\]#', $withoutExt);
            $kebab = array_map(fn($s) => Str::kebab($s), $segments);

            $alias = 'nawasara-google-people.' . implode('.', $kebab);

            // Registrasi komponen ke Livewire
            Livewire::component($alias, $class);
        }
    }
}
