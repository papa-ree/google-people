<?php

namespace Nawasara\GooglePeople\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Nawasara\GooglePeople\Services\GooglePeopleService;

class SyncContactToGooglePeopleJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Data yang akan disinkronkan
     */
    protected $name;
    protected $nip;
    protected $phone;

    /**
     * UUID user pemilik tiket
     */
    protected $userUuid;

    /**
     * Create a new job instance.
     */
    public function __construct($name, $nip, $phone, $userUuid)
    {
        $this->name = $name;
        $this->nip = $nip;
        $this->phone = $phone;
        $this->userUuid = $userUuid;
    }

    public function handle(GooglePeopleService $google): void
    {

        try {
            $success = $google->createContact(
                $this->name,
                $this->nip,
                $this->phone,
                $this->userUuid,
            );

            if ($success) {
                Log::info("Kontak {$this->phone} berhasil disinkronkan ke Google People.");
            } else {
                Log::info("Session {$this->phone} sudah ada atau gagal ditambahkan ke Google People.");
            }

        } catch (\Throwable $e) {
            Log::error('Gagal menyinkronkan kontak ke Google People.', [
                'phone' => $this->phone,
                'error' => $e->getMessage(),
            ]);

            // Jika ingin retry otomatis (misal token expired), biarkan job gagal dan masuk ke retry queue
            throw $e;
        }
    }
}
