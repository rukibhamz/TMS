<?php

namespace App\Services;

use App\Models\User;

class UserProvisioner
{
    public function fromEntra(string $oid, string $name, string $email, ?string $jobTitle = null): User
    {
        $user = User::query()->withTrashed()->where('entra_oid', $oid)->first();

        if ($user?->trashed()) {
            $user->restore();
        }

        if ($user === null) {
            $user = User::query()->create([
                'entra_oid' => $oid,
                'name' => $name,
                'email' => $email,
                'job_title' => $jobTitle,
                'status' => 'active',
                'password' => null,
            ]);

            $user->assignRole($this->initialRoleForEmail($email));

            return $user;
        }

        $user->fill([
            'name' => $name,
            'email' => $email,
            'job_title' => $jobTitle ?? $user->job_title,
        ]);
        $user->save();

        return $user;
    }

    private function initialRoleForEmail(string $email): string
    {
        $admins = collect(explode(',', (string) config('app.bootstrap_admin_emails')))
            ->map(fn (string $value) => strtolower(trim($value)))
            ->filter()
            ->all();

        if ($admins !== [] && in_array(strtolower($email), $admins, true)) {
            return 'admin';
        }

        return 'staff';
    }
}