<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Auth;

use App\Actions\Admin\ChangeAdminPassword;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdatePasswordRequest;
use App\Models\Admin;
use App\Services\Auth\AdminSessionManager;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ForcePasswordChangeController extends Controller
{
    public function edit(Request $request): View|RedirectResponse
    {
        /** @var Admin $admin */
        $admin = $request->user('admin');

        if (! $admin->must_change_password) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.auth.force-password-change');
    }

    public function update(UpdatePasswordRequest $request, ChangeAdminPassword $change, AdminSessionManager $sessions): RedirectResponse
    {
        /** @var Admin $admin */
        $admin = $request->user('admin');

        $change($admin, (string) $request->validated('password'));
        $sessions->revokeOthers($admin, $request->session()->getId());

        return redirect()->route('admin.dashboard')->with('status', 'Your password has been changed.');
    }
}
