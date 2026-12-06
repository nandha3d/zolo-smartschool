<?php

namespace App\Services\ControlPlane;

use App\Models\School;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;

class TenantImpersonationService
{
    public const SESSION_KEY = 'zolo_impersonation';

    public function __construct(private readonly AuditLogService $audit) {}

    public function start(User $operator, School $school, string $reason, int $ttlMinutes = 30): void
    {
        if (!$operator->hasRole('Super Admin')) {
            throw new \RuntimeException('Only Super Admin operators can start tenant impersonation.');
        }

        $ttlMinutes = max(5, min(30, $ttlMinutes));
        $expiresAt = now()->addMinutes($ttlMinutes);

        DB::setDefaultConnection('school');
        Config::set('database.connections.school.database', $school->database_name);
        DB::purge('school');
        DB::connection('school')->reconnect();
        DB::setDefaultConnection('school');

        $schoolAdmin = User::on('school')
            ->where('school_id', $school->id)
            ->whereHas('roles', fn ($q) => $q->where('name', 'School Admin'))
            ->first();

        if (!$schoolAdmin) {
            DB::setDefaultConnection('mysql');
            throw new \RuntimeException("No School Admin user found in tenant {$school->code}.");
        }

        Session::put(self::SESSION_KEY, [
            'operator_id' => $operator->id,
            'operator_email' => $operator->email,
            'school_id' => $school->id,
            'school_name' => $school->name,
            'school_code' => $school->code,
            'reason' => $reason,
            'started_at' => now()->toIso8601String(),
            'expires_at' => $expiresAt->toIso8601String(),
        ]);

        Session::put('school_database_name', $school->database_name);
        Auth::login($schoolAdmin);

        $this->audit->record(
            'tenant.impersonation.started',
            $school->id,
            School::class,
            $school->id,
            null,
            ['school_admin_id' => $schoolAdmin->id, 'expires_at' => $expiresAt->toIso8601String()],
            $reason,
            $schoolAdmin->id
        );
    }

    public function stop(): void
    {
        $ctx = Session::get(self::SESSION_KEY);
        if (!$ctx) {
            return;
        }

        DB::setDefaultConnection('mysql');
        Session::forget(['school_database_name', self::SESSION_KEY]);

        $operator = User::on('mysql')->find($ctx['operator_id'] ?? 0);
        if ($operator) {
            Auth::login($operator);
        }

        $this->audit->record(
            'tenant.impersonation.ended',
            $ctx['school_id'] ?? null,
            School::class,
            $ctx['school_id'] ?? null,
            null,
            ['operator_id' => $ctx['operator_id'] ?? null],
            $ctx['reason'] ?? null
        );
    }
}
