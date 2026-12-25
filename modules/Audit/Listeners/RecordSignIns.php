<?php

namespace Modules\Audit\Listeners;

use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Contracts\Events\Dispatcher;
use Modules\Audit\Enums\AuditAction;
use Modules\Audit\Services\AuditRecorder;

class RecordSignIns
{
    public function __construct(private readonly AuditRecorder $recorder) {}

    public function login(Login $event): void
    {
        $this->recorder->signIn(AuditAction::Login, $event->user);
    }

    public function logout(Logout $event): void
    {
        if ($event->user !== null) {
            $this->recorder->signIn(AuditAction::Logout, $event->user);
        }
    }

    /** Keeps the email that was tried, never the password. */
    public function failed(Failed $event): void
    {
        $email = $event->credentials['email'] ?? null;

        $this->recorder->signIn(AuditAction::FailedLogin, null, is_string($email) ? $email : null);
    }

    public function subscribe(Dispatcher $events): void
    {
        $events->listen(Login::class, [self::class, 'login']);
        $events->listen(Logout::class, [self::class, 'logout']);
        $events->listen(Failed::class, [self::class, 'failed']);
    }
}
