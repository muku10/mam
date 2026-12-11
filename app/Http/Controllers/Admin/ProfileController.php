<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateProfileRequest;
use App\Models\Admin;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('admin.profile.edit', ['admin' => $request->user('admin')]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        /** @var Admin $admin */
        $admin = $request->user('admin');

        // Before/after values are recorded by the LogsActivity trait.
        $admin->fill([
            'name' => (string) $request->validated('name'),
            'email' => Str::lower((string) $request->validated('email')),
        ])->save();

        return redirect()->route('admin.profile.edit')->with('status', 'Profile updated.');
    }
}
