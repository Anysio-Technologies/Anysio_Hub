<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $users = User::query()
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->withCount('subscriptions')
            ->latest()->paginate(25)->withQueryString();

        return view('admin.users.index', compact('users', 'search'));
    }

    public function show(User $user): View
    {
        return view('admin.users.show', [
            'user' => $user->load(['organisations', 'subscriptions.product', 'subscriptions.plan']),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'status' => ['required', Rule::in([User::STATUS_ACTIVE, User::STATUS_INACTIVE])],
            'is_platform_admin' => ['sometimes', 'boolean'],
        ]);

        if ($user->is($request->user()) && ($data['status'] !== User::STATUS_ACTIVE || ! $request->boolean('is_platform_admin'))) {
            return back()->with('error', 'You cannot deactivate yourself or remove your own admin access.');
        }

        $user->fill(collect($data)->except('is_platform_admin')->all());
        $user->is_platform_admin = $request->boolean('is_platform_admin');
        $user->save();

        return back()->with('success', 'Account saved.');
    }

    public function sendPasswordLink(User $user): RedirectResponse
    {
        $status = Password::sendResetLink(['email' => $user->email]);

        return back()->with($status === Password::RESET_LINK_SENT ? 'success' : 'error', __($status));
    }
}
