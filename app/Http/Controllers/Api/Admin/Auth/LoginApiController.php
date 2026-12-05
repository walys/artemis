<?php

namespace App\Http\Controllers\Api\Admin\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class LoginApiController extends Controller
{
    /**
     * Autenticar usuário Admin.
     */
    public function store(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $guard = Auth::guard('admin');

        if (!$guard->attempt($credentials, false)) {
            throw ValidationException::withMessages([
                'email' => [
                    __('As credenciais informadas são inválidas.'),
                ],
            ]);
        }

        $user = $guard->user();

        $company = $user->companies()
            ->with('country')
            ->first();

        if (!$company) {
            $guard->logout();

            throw ValidationException::withMessages([
                'email' => [
                    __('Este usuário não está vinculado a uma empresa.'),
                ],
            ]);
        }

        $request->session()->regenerate();

        return response()->json([
            'message' => __('Login realizado com sucesso.'),
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
            'company' => [
                'id' => $company->id,
                'name' => $company->name,
                'is_owner' => (bool) $company->pivot->is_owner,
            ],
        ]);
    }

    /**
     * Consultar usuário Admin autenticado.
     */
    public function me(Request $request): JsonResponse
    {
        $user = Auth::guard('admin')->user();

        if (!$user) {
            return response()->json([
                'message' => __('Não autenticado.'),
            ], 401);
        }

        $company = $user->companies()
            ->with('country')
            ->first();

        if (!$company) {
            Auth::guard('admin')->logout();

            return response()->json([
                'message' => __('Usuário sem empresa vinculada.'),
            ], 403);
        }

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
            'company' => [
                'id' => $company->id,
                'name' => $company->name,
                'is_owner' => (bool) $company->pivot->is_owner,
            ],
            'token' => $request->session()->token(),
        ]);
    }

    /**
     * Encerrar sessão Admin.
     */
    public function destroy(Request $request): JsonResponse
    {
        Auth::guard('admin')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json([
            'message' => __('Sessão encerrada com sucesso.'),
        ]);
    }
}
