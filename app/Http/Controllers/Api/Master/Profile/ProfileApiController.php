<?php

namespace App\Http\Controllers\Api\Master\Profile;

use App\Enums\Subscriptions\AuditOrigin;
use App\Http\Controllers\Controller;
use App\Http\Requests\Master\Profile\UpdatePasswordRequest;
use App\Http\Requests\Master\Profile\UpdateProfileRequest;
use App\Models\Users\UserMaster;
use App\Services\Audit\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;

class ProfileApiController extends Controller
{
    public function __construct(
        private AuditLogService $audit,
    ) {}

    /**
     * Atualiza o perfil do Master (nome, e-mail, language, theme, notifications).
     */
    public function update(UpdateProfileRequest $request): JsonResponse
    {
        $master = $request->user('master');
        $validated = $request->validated();

        $previous = [
            'name' => $master->name,
            'email' => $master->email,
            'language' => $master->settings?->language,
            'theme' => $master->settings?->theme,
            'notifications' => (bool) ($master->settings?->notifications ?? true),
        ];

        $master->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
        ]);

        $master->settings()->updateOrCreate(
            ['user_master_id' => $master->id],
            [
                'language' => $validated['language'],
                'theme' => $validated['theme'],
                'notifications' => (bool) $validated['notifications'],
            ]
        );

        $this->audit->log(
            event: 'profile.updated',
            origin: AuditOrigin::Master,
            userMaster: $master,
            auditableType: UserMaster::class,
            auditableId: $master->id,
            description: 'Perfil do Master atualizado.',
            previousState: $previous,
            newState: [
                'name' => $validated['name'],
                'email' => $validated['email'],
                'language' => $validated['language'],
                'theme' => $validated['theme'],
                'notifications' => (bool) $validated['notifications'],
            ],
        );

        return response()->json([
            'message' => __('Perfil atualizado com sucesso.'),
            'profile' => [
                'id' => $master->id,
                'name' => $master->name,
                'email' => $master->email,
                'language' => $validated['language'],
                'theme' => $validated['theme'],
                'notifications' => (bool) $validated['notifications'],
            ],
        ]);
    }

    /**
     * Atualiza a senha do Master (com current_password).
     */
    public function updatePassword(UpdatePasswordRequest $request): JsonResponse
    {
        $master = $request->user('master');
        $validated = $request->validated();

        $master->update([
            'password' => Hash::make($validated['password']),
        ]);

        $this->audit->log(
            event: 'profile.password_updated',
            origin: AuditOrigin::Master,
            userMaster: $master,
            auditableType: UserMaster::class,
            auditableId: $master->id,
            description: 'Senha do Master atualizada.',
        );

        return response()->json([
            'message' => __('Senha atualizada com sucesso.'),
        ]);
    }
}