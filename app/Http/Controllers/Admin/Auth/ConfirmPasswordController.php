<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Auth\ConfirmPasswordRequest;
use App\Models\Admin;
use App\Services\Security\AuditLogger;
use App\Support\SafeRedirect;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class ConfirmPasswordController extends Controller
{
    public function show(): View
    {
        return view('admin.auth.confirm-password');
    }

    public function store(ConfirmPasswordRequest $request, AuditLogger $audit): RedirectResponse
    {
        $request->session()->put('auth.password_confirmed_at', now()->getTimestamp());

        /** @var Admin $admin */
        $admin = $request->user('admin');
        $audit->log('admin.password.confirmed', 'Admin re-authenticated for a sensitive action', causer: $admin, subject: $admin);

        return SafeRedirect::intended($request, 'admin.dashboard');
    }
}
