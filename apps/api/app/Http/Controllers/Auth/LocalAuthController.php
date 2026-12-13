<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\User;
use App\Services\AuditLogger;
use Database\Seeders\RoleSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpKernel\Exception\HttpException;

class LocalAuthController extends Controller
{
    public function login(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        if (! app()->environment('local')) {
            throw new HttpException(404, 'Not found.');
        }

        if (! config('app.allow_local_login')) {
            throw new HttpException(404, 'Not found.');
        }

        $role = (string) $request->query('role', 'admin');
        if (! in_array($role, ['admin', 'hod', 'staff', 'executive', 'hr', 'finance'], true)) {
            $role = 'admin';
        }

        $this->seedRolesOnce();

        $department = Department::query()->firstOrCreate(
            ['name' => 'Events'],
            ['parent_id' => null, 'head_user_id' => null],
        );

        $email = "local.{$role}@tms.test";

        $user = User::query()->firstOrCreate(
            ['email' => $email],
            [
                'entra_oid' => 'local-'.$role,
                'name' => 'Local '.ucfirst($role),
                'job_title' => 'Local '.$role,
                'department_id' => $department->id,
                'status' => 'active',
                'email_verified_at' => now(),
            ],
        );

        if ($user->department_id === null) {
            $user->department_id = $department->id;
            $user->save();
        }

        if (! $user->hasRole($role)) {
            $user->syncRoles([$role]);
        }

        Auth::login($user);
        $request->session()->regenerate();

        $auditLogger->record(
            $user,
            'login',
            'user',
            $user->id,
            ['method' => 'local'],
            $request->ip(),
        );

        return redirect()->away(config('app.frontend_url').'/dashboard');
    }

    private function seedRolesOnce(): void
    {
        if (\Spatie\Permission\Models\Role::query()->exists()) {
            return;
        }

        (new RoleSeeder)->run();
    }
}
