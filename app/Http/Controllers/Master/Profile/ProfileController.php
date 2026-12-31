<?php

namespace App\Http\Controllers\Master\Profile;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    public function edit(Request $request): Response
    {
        $master = Auth::guard('master')->user();
        $master->load('settings');

        return Inertia::render('master/profile/Index', [
            'profile' => [
                'id' => $master->id,
                'name' => $master->name,
                'email' => $master->email,
                'language' => $master->settings?->language ?? 'pt-BR',
                'theme' => $master->settings?->theme ?? 'light',
                'notifications' => (bool) ($master->settings?->notifications ?? true),
            ],
        ]);
    }
}