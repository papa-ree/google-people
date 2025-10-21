<?php

namespace Nawasara\GooglePeople\Commands;

use Illuminate\Console\Command;

class InstallGooglePeopleCommand extends Command
{
    protected $signature = 'google-people:install';
    protected $description = 'Install Google People package (publish config, migrate, seed, etc)';

    public function handle()
    {
        $this->info('⚡ Installing Google People package...');

        // 1. Publish config
        $this->callSilent('vendor:publish', [
            '--provider' => "Nawasara\\GooglePeople\\GooglePeopleServiceProvider",
            '--tag' => "google-people-config",
            '--force' => true,
        ]);
        $this->info('📦 Config published');

        $this->info('✅ Google People package installed successfully!');
    }
}
