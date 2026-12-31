<?php

namespace App\Http\Controllers\Admin\Profile;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    public function edit(Request $request): Response
    {
        $user = Auth::guard('admin')->user();
        $user->load('settings');

        $profile = [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'cpf' => $user->cpf,
            'language' => $user->settings?->language ?? 'pt-BR',
            'theme' => $user->settings?->theme ?? 'light',
            'notifications' => (bool) ($user->settings?->notifications ?? true),
        ];

        return Inertia::render('admin/profile/Index', [
            'profile' => $profile,
        ]);
    }
}