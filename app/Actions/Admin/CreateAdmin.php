<?php

declare(strict_types=1);

namespace App\Actions\Admin;

use App\Models\Admin;
use App\Services\Security\AuditLogger;
use App\Support\PasswordGenerator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class CreateAdmin
{
    public function __construct(
        private readonly ChangeAdminPassword $changePassword,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @param  array{name: string, email: string, role: string}  $data
     * @return array{0: Admin, 1: string} the admin and the one-time temporary password
     */
    public function __invoke(array $data, Admin $actor): array
    {
        $temporaryPassword = PasswordGenerator::generate();

        $admin = DB::transaction(function () use ($data, $actor, $temporaryPassword): Admin {
            $admin = new Admin;
            $admin->fill(['name' => $data['name'], 'email' => Str::lower($data['email'])]);
            $admin->forceFill(['password' => $temporaryPassword, 'is_active' => true, 'must_change_password' => true]);
            $admin->save();

            ($this->changePassword)($admin, $temporaryPassword, $actor, requireChangeOnNextLogin: true);
            $admin->syncRoles([$data['role']]);

            return $admin;
        });

        $this->audit->log('admin.created', 'Admin account created', causer: $actor, subject: $admin, properties: [
            'role' => $data['role'],
        ], logName: 'admin');

        return [$admin, $temporaryPassword];
    }
}
