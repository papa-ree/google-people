<?php

namespace Nawasara\GooglePeople\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Nawasara\GooglePeople\Services\GooglePeopleService;
use Paparee\BaleNawasara\App\Models\HelpdeskForm;

class SyncContactToGooglePeopleJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Ticket ID yang akan disinkronkan
     */
    protected $ticketId;

    /**
     * UUID user pemilik tiket
     */
    protected $userUuid;

    /**
     * Create a new job instance.
     */
    public function __construct($ticketId, $userUuid)
    {
        $this->ticketId = $ticketId;
        $this->userUuid = $userUuid;
    }

    public function handle(GooglePeopleService $google): void
    {
        $ticket = HelpdeskForm::find($this->ticketId);

        if (!$ticket) {
            Log::warning("SyncContactToGooglePeopleJob: Tiket dengan ID {$this->ticketId} tidak ditemukan.");
            return;
        }

        try {
            $success = $google->createContact(
                $ticket->name,
                $ticket->nip,
                $ticket->phone,
                $this->userUuid,
            );

            if ($success) {
                Log::info("Kontak {$ticket->phone} berhasil disinkronkan ke Google People.");
            } else {
                Log::info("Session {$ticket->session} sudah ada atau gagal ditambahkan ke Google People.");
            }

        } catch (\Throwable $e) {
            Log::error('Gagal menyinkronkan kontak ke Google People.', [
                'ticket_id' => $this->ticketId,
                'error' => $e->getMessage(),
            ]);

            // Jika ingin retry otomatis (misal token expired), biarkan job gagal dan masuk ke retry queue
            throw $e;
        }
    }
}
