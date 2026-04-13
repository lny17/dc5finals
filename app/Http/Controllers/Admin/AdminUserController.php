<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class AdminUserController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->only(['search', 'status', 'role']);

        $users = User::query()
            ->when($filters['search'] ?? null, fn ($query, $search) => $query
                ->where(fn ($inner) => $inner
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")))
            ->when(($filters['status'] ?? '') !== '', fn ($query) => $query
                ->where('is_active', ($filters['status'] ?? 'active') === 'active'))
            ->when($filters['role'] ?? null, fn ($query, $role) => $query
                ->where('admin_role', $role))
            ->orderByDesc('created_at')
            ->get();

        return Inertia::render('Admin/Users', [
            'users' => $users,
            'filters' => $filters,
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'is_admin' => ['required', 'boolean'],
            'admin_role' => [
                'nullable',
                Rule::requiredIf(fn () => $request->boolean('is_admin')),
                'in:super_admin,content_admin,analytics_admin',
            ],
            'is_active' => ['required', 'boolean'],
        ]);

        $actor = $request->user();
        $isSuperAdmin = $actor?->isSuperAdmin() ?? false;
        $isSelf = $actor?->is($user) ?? false;

        if (! $isSuperAdmin && $user->isAdmin() && ! $isSelf) {
            return back()->with('error', 'Only super admins can edit other admin accounts.');
        }

        if ($isSelf && ! $request->boolean('is_active')) {
            return back()->with('error', 'You cannot deactivate your own account.');
        }

        $updates = [
            'name' => $request->string('name')->toString(),
            'email' => $request->string('email')->toString(),
            'is_active' => $request->boolean('is_active'),
        ];

        if ($isSuperAdmin) {
            $updates['is_admin'] = $request->boolean('is_admin');
            $updates['admin_role'] = $request->boolean('is_admin')
                ? $request->input('admin_role', 'content_admin')
                : null;
        } else {
            $updates['is_admin'] = $user->is_admin;
            $updates['admin_role'] = $user->admin_role;

            if ($user->isAdmin()) {
                $updates['is_active'] = $user->is_active;
            }
        }

        $user->update($updates);

        return back()->with('success', 'User updated successfully.');
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        if ($request->user()?->id === $user->id) {
            return back()->with('error', 'You cannot deactivate your own account.');
        }

        if (! $request->user()?->isSuperAdmin() && $user->isAdmin()) {
            abort(403);
        }

        $user->update([
            'is_active' => ! $user->is_active,
        ]);

        return back()->with('success', 'User status updated.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $actor = $request->user();

        if (! $actor) {
            abort(403);
        }

        if ($actor->is($user)) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        $user->delete();

        return back()->with('success', 'User deleted successfully.');
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        if (! $request->user()?->isSuperAdmin()) {
            abort(403);
        }

        $temporaryPassword = 'Temp-' . Str::upper(Str::random(8));

        $user->update([
            'password' => Hash::make($temporaryPassword),
        ]);

        return back()
            ->with('success', 'Password reset successfully.')
            ->with('temp_password', $temporaryPassword);
    }
}
