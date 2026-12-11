<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\CreateAdmin;
use App\Actions\Admin\DeleteAdmin;
use App\Actions\Admin\ResetAdminSecurity;
use App\Actions\Admin\UpdateAdmin;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAdminRequest;
use App\Http\Requests\Admin\UpdateAdminRequest;
use App\Models\Admin;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AdminUserController extends Controller
{
    private const ROLES = ['super-admin' => 'Super admin', 'editor' => 'Editor', 'viewer' => 'Viewer'];

    public function index(): View
    {
        Gate::authorize('viewAny', Admin::class);

        return view('admin.admins.index', [
            'admins' => Admin::query()->with('roles')->orderBy('name')->paginate(25),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Admin::class);

        return view('admin.admins.create', ['roles' => self::ROLES]);
    }

    public function store(StoreAdminRequest $request, CreateAdmin $create): RedirectResponse
    {
        /** @var Admin $actor */
        $actor = $request->user('admin');

        /** @var array{name: string, email: string, role: string} $data */
        $data = $request->validated();
        [$admin, $password] = $create($data, $actor);

        return redirect()->route('admin.admins.index')
            ->with('status', 'Admin account created.')
            ->with('temporary_password', ['email' => $admin->email, 'password' => $password]);
    }

    public function edit(Request $request, Admin $admin): View
    {
        Gate::authorize('update', $admin);

        return view('admin.admins.edit', [
            'admin' => $admin,
            'roles' => self::ROLES,
            'isSelf' => $admin->is($request->user('admin')),
        ]);
    }

    public function update(UpdateAdminRequest $request, Admin $admin, UpdateAdmin $update): RedirectResponse
    {
        /** @var Admin $actor */
        $actor = $request->user('admin');

        $update($admin, [
            'name' => (string) $request->validated('name'),
            'email' => (string) $request->validated('email'),
            'role' => $request->validated('role'),
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : null,
        ], $actor);

        return redirect()->route('admin.admins.index')->with('status', 'Admin account updated.');
    }

    public function destroy(Request $request, Admin $admin, DeleteAdmin $delete): RedirectResponse
    {
        Gate::authorize('delete', $admin);

        /** @var Admin $actor */
        $actor = $request->user('admin');
        $delete($admin, $actor);

        return redirect()->route('admin.admins.index')->with('status', 'Admin account deleted.');
    }

    public function resetPassword(Request $request, Admin $admin, ResetAdminSecurity $reset): RedirectResponse
    {
        Gate::authorize('manageSecurity', $admin);

        /** @var Admin $actor */
        $actor = $request->user('admin');
        $password = $reset->resetPassword($admin, $actor);

        return redirect()->route('admin.admins.edit', $admin)
            ->with('status', 'Password reset. The admin must change it at next sign-in.')
            ->with('temporary_password', ['email' => $admin->email, 'password' => $password]);
    }

    public function resetTwoFactor(Request $request, Admin $admin, ResetAdminSecurity $reset): RedirectResponse
    {
        Gate::authorize('manageSecurity', $admin);

        /** @var Admin $actor */
        $actor = $request->user('admin');
        $reset->resetTwoFactor($admin, $actor);

        return redirect()->route('admin.admins.edit', $admin)->with('status', 'Two-factor authentication reset. The admin must enrol again at next sign-in.');
    }

    public function unlock(Request $request, Admin $admin, ResetAdminSecurity $reset): RedirectResponse
    {
        Gate::authorize('manageSecurity', $admin);

        /** @var Admin $actor */
        $actor = $request->user('admin');
        $reset->unlock($admin, $actor);

        return redirect()->route('admin.admins.edit', $admin)->with('status', 'Account unlocked.');
    }
}
