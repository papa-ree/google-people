<?php

namespace Nawasara\GooglePeople\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Paparee\BaleNawasara\App\Models\PicContact;
use Exception;

class GooglePeopleService
{
    protected string $cacheAccessKey = 'google_access_token';
    protected string $cacheRefreshKey = 'google_refresh_token';

    /**
     * Generate Google OAuth2 login URL
     */
    public function getAuthUrl(): string
    {
        $state = Str::random(16);
        Session::put('oauth2_state', $state);

        $params = [
            'response_type' => 'code',
            'client_id' => config('nawasara-google-people.google.client_id'),
            'redirect_uri' => config('nawasara-google-people.google.redirect_uri'),
            'scope' => config('nawasara-google-people.google.scope'),
            'access_type' => 'offline',
            'include_granted_scopes' => 'true',
            'state' => $state,
            'prompt' => 'consent',
        ];

        return config('nawasara-google-people.google.auth_endpoint') . '?' . http_build_query($params);
    }

    /**
     * Handle OAuth callback: exchange code for tokens & cache them
     */
    public function handleCallback(string $state, ?string $code): array
    {
        if ($state !== Session::get('oauth2_state')) {
            abort(403, 'Invalid state token.');
        }

        if (!$code) {
            throw new Exception('Authorization code missing.');
        }

        $response = Http::asForm()->post(config('nawasara-google-people.google.token_endpoint'), [
            'code' => $code,
            'client_id' => config('nawasara-google-people.google.client_id'),
            'client_secret' => config('nawasara-google-people.google.client_secret'),
            'redirect_uri' => config('nawasara-google-people.google.redirect_uri'),
            'grant_type' => 'authorization_code',
        ]);

        if ($response->failed()) {
            throw new Exception('Failed to retrieve token from Google: ' . $response->body());
        }

        $tokens = $response->json();

        // Simpan ke cache (1 jam untuk access token)
        Cache::put($this->cacheAccessKey, $tokens['access_token'], now()->addSeconds($tokens['expires_in'] ?? 3600));

        // Refresh token disimpan tanpa kedaluwarsa
        if (!empty($tokens['refresh_token'])) {
            Cache::forever($this->cacheRefreshKey, $tokens['refresh_token']);
        }

        return $tokens;
    }

    /**
     * Get valid access token (auto refresh if expired)
     */
    protected function getAccessToken(): ?string
    {
        $accessToken = Cache::get($this->cacheAccessKey);

        if ($accessToken) {
            return $accessToken;
        }

        $refreshToken = Cache::get($this->cacheRefreshKey);
        if (!$refreshToken) {
            logger()->warning('Google refresh token not found.');
            return null;
        }

        $response = Http::asForm()->post(config('nawasara-google-people.google.token_endpoint'), [
            'client_id' => config('nawasara-google-people.google.client_id'),
            'client_secret' => config('nawasara-google-people.google.client_secret'),
            'grant_type' => 'refresh_token',
            'refresh_token' => $refreshToken,
        ]);

        if ($response->failed()) {
            logger()->error('Failed to refresh Google token', ['response' => $response->body()]);
            return null;
        }

        $tokens = $response->json();
        $newAccessToken = $tokens['access_token'] ?? null;

        if ($newAccessToken) {
            Cache::put($this->cacheAccessKey, $newAccessToken, now()->addSeconds($tokens['expires_in'] ?? 3600));
        }

        return $newAccessToken;
    }

    /**
     * Get user profile (auto refresh if 401)
     */
    public function getProfile(): ?array
    {
        $token = $this->getAccessToken();

        if (!$token) {
            return null;
        }

        $response = Http::withToken($token)
            ->get('https://people.googleapis.com/v1/people/me', [
                'personFields' => 'names,emailAddresses,phoneNumbers',
            ]);

        // Auto refresh jika token kadaluarsa
        if ($response->status() === 401) {
            $token = $this->getAccessToken(); // refresh
            if (!$token)
                return null;

            $response = Http::withToken($token)
                ->get('https://people.googleapis.com/v1/people/me', [
                    'personFields' => 'names,emailAddresses,phoneNumbers',
                ]);
        }

        return $response->successful() ? $response->json() : null;
    }

    /**
     * Create a new contact on Google People
     */
    public function createContact(string $name, ?string $nip, string $phone, string $userUuid): bool
    {
        $phoneHash = hash('sha256', $phone);
        $exists = PicContact::where('contact_phone_hash', $phoneHash)->exists();

        if ($exists) {
            return false;
        }

        $person = [
            'names' => [
                [
                    'givenName' => $name,
                    'familyName' => (string) ($nip ?? ''),
                ]
            ],
            'phoneNumbers' => [
                [
                    'value' => $phone,
                ]
            ],
        ];

        $token = $this->getAccessToken();

        if (!$token) {
            logger()->error('Tidak ada token Google aktif untuk membuat kontak.');
            return false;
        }

        $response = Http::withToken($token)
            ->withHeaders(['Content-Type' => 'application/json'])
            ->post(config('nawasara-google-people.google.create_contact_endpoint'), $person);

        if ($response->status() === 401) {
            // Token expired, refresh otomatis dan coba ulang
            $token = $this->getAccessToken();
            if ($token) {
                $response = Http::withToken($token)
                    ->withHeaders(['Content-Type' => 'application/json'])
                    ->post(config('nawasara-google-people.google.create_contact_endpoint'), $person);
            }
        }

        if ($response->failed()) {
            logger()->error('Gagal membuat kontak di Google People', [
                'response' => $response->body(),
                'phone' => $phone,
            ]);
            return false;
        }

        PicContact::create([
            'contact_name' => $name,
            'contact_phone' => $phone,
            'contact_phone_hash' => $phoneHash,
            'contact_job' => '-',
            'contact_office' => '-',
            'user_uuid' => $userUuid,
        ]);

        return true;
    }

    /**
     * Force auto login (if refresh token exists)
     */
    public function autoLoginIfPossible(): bool
    {
        $accessToken = $this->getAccessToken();

        if ($accessToken) {
            logger()->info('Auto login ke Google People berhasil menggunakan refresh token.');
            return true;
        }

        logger()->warning('Tidak dapat auto login ke Google People - refresh token tidak ditemukan.');
        return false;
    }
}
