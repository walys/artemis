<?php

namespace App\Enums\Subscriptions;

enum AuditOrigin: string
{
    case User = 'user';
    case Master = 'master';
    case System = 'system';
    case Gateway = 'gateway';

    public function label(): string
    {
        return match ($this) {
            self::User => __('Usuário'),
            self::Master => __('Master'),
            self::System => __('Sistema'),
            self::Gateway => __('Gateway'),
        };
    }
}