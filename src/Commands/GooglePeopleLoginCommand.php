<?php

namespace Nawasara\GooglePeople\Commands;

use Illuminate\Console\Command;
use Nawasara\GooglePeople\Services\GooglePeopleService;

class GooglePeopleLoginCommand extends Command
{
    /**
     * Nama command
     */
    protected $signature = 'google-people:login';

    /**
     * Deskripsi command
     */
    protected $description = 'Auto login ke Google People API menggunakan refresh token dari akun Gmail yang ditentukan di .env';

    protected GooglePeopleService $googleService;

    public function __construct(GooglePeopleService $googleService)
    {
        parent::__construct();
        $this->googleService = $googleService;
    }

    /**
     * Eksekusi command
     */
    public function handle(): int
    {
        $email = config('nawasara-google-people.google.account_email', env('GOOGLE_ACCOUNT_EMAIL'));

        if (!$email) {
            $this->error('❌ GOOGLE_ACCOUNT_EMAIL belum diset di file .env');
            return self::FAILURE;
        }

        $this->info("🔍 Mencoba login ke Google People API dengan akun: {$email}");

        $loggedIn = $this->googleService->autoLoginIfPossible();

        if ($loggedIn) {
            $this->info('✅ Auto login berhasil. Token aktif dan tersimpan di cache.');
            return self::SUCCESS;
        }

        $this->error('❌ Gagal auto login ke Google People. Silakan lakukan login manual melalui browser untuk memperbarui refresh token.');
        return self::FAILURE;
    }
}
