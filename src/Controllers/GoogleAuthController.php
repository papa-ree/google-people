<?php

namespace Nawasara\GooglePeople\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Nawasara\GooglePeople\Services\GooglePeopleService;

class GoogleAuthController extends Controller
{
    protected GooglePeopleService $googleService;

    public function __construct(GooglePeopleService $googleService)
    {
        $this->googleService = $googleService;
    }

    public function redirectToGoogle()
    {
        return redirect()->away($this->googleService->getAuthUrl());
    }

    public function callback(Request $request)
    {
        try {
            $this->googleService->handleCallback(
                $request->get('state'),
                $request->get('code')
            );

            return redirect()
                ->route('tickets.index')
                ->with('success', '✅ Berhasil login ke Google!');
        } catch (\Throwable $e) {
            return redirect()
                ->route('tickets.index')
                ->with('error', 'Google login gagal: ' . $e->getMessage());
        }
    }
}
