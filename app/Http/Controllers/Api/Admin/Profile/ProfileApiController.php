<?php

namespace App\Http\Controllers\Api\Admin\Profile;

use App\Enums\Subscriptions\AuditOrigin;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Profile\UpdatePasswordRequest;
use App\Http\Requests\Admin\Profile\UpdateProfileRequest;
use App\Models\User;
use App\Services\Admin\Registration\DocumentValidationService;
use App\Services\Audit\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;

class ProfileApiController extends Controller
{
    public function __construct(
        private AuditLogService $audit,
        private DocumentValidationService $documentValidation,
    ) {}

    /**
     * Atualiza o perfil do Admin (nome, e-mail, cpf, language).
     */
    public function update(UpdateProfileRequest $request): JsonResponse
    {
        $user = $request->user('admin');
        $validated = $request->validated();

        // O CPF já foi normalizado e validado no FormRequest;
        // aqui só garantimos que ele está no formato canônico (só dígitos).
        $cpf = ! empty($validated['cpf']) ? $validated['cpf'] : null;

        $previous = [
            'name' => $user->name,
            'email' => $user->email,
            'cpf' => $user->cpf,
            'language' => $user->settings?->language,
        ];

        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'cpf' => $cpf,
        ]);

        $user->settings()->updateOrCreate(
            ['user_id' => $user->id],
            ['language' => $validated['language']]
        );

        $this->audit->log(
            event: 'profile.updated',
            origin: AuditOrigin::User,
            user: $user,
            auditableType: User::class,
            auditableId: $user->id,
            description: 'Perfil do Admin atualizado.',
            previousState: $previous,
            newState: [
                'name' => $validated['name'],
                'email' => $validated['email'],
                'cpf' => $cpf,
                'language' => $validated['language'],
            ],
        );

        return response()->json([
            'message' => __('Perfil atualizado com sucesso.'),
            'profile' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'cpf' => $user->cpf,
                'language' => $validated['language'],
            ],
        ]);
    }

    /**
     * Atualiza a senha do Admin (com current_password).
     */
    public function updatePassword(UpdatePasswordRequest $request): JsonResponse
    {
        $user = $request->user('admin');
        $validated = $request->validated();

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        $this->audit->log(
            event: 'profile.password_updated',
            origin: AuditOrigin::User,
            user: $user,
            auditableType: User::class,
            auditableId: $user->id,
            description: 'Senha do Admin atualizada.',
        );

        return response()->json([
            'message' => __('Senha atualizada com sucesso.'),
        ]);
    }
}