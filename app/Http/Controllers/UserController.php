<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\Users\StoreUserRequest;
use App\Http\Requests\Users\UpdateUserRequest;
use App\Models\User;
use App\Support\SystemPages;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        $users = User::query()
            ->orderByRaw("CASE WHEN role = 'admin' THEN 0 ELSE 1 END")
            ->orderBy('id')
            ->get();

        $editableRoles = [
            UserRole::ExecutiveViewer,
            UserRole::FleetSupervisor,
            UserRole::OperationsManager,
        ];

        return view('users.index', [
            'users' => $users,
            'systemPages' => SystemPages::all(),
            'editableRoles' => $editableRoles,
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $allowedPages = array_values(array_unique($validated['allowed_pages'] ?? []));

        $user = new User([
            'name' => trim((string) $validated['name']),
            'email' => strtolower(trim((string) $validated['email'])),
            'password' => (string) $validated['password'],
            'job_title' => isset($validated['job_title']) && trim((string) $validated['job_title']) !== ''
                ? trim((string) $validated['job_title'])
                : null,
            'role' => $validated['role'],
            'is_active' => $request->boolean('is_active', true),
            'allowed_pages' => $allowedPages,
        ]);
        $user->email_verified_at = now();
        $user->save();

        return redirect()
            ->route('users.index')
            ->with('status', sprintf('تم إنشاء حساب المستخدم "%s" بصلاحية الوصول إلى %d صفحة بنجاح.', $user->name, count($allowedPages)));
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $validated = $request->validated();
        $isLockedAdmin = $user->isProtectedAdmin() || $user->id === $request->user()?->id;

        $payload = [
            'name' => trim((string) $validated['name']),
            'email' => strtolower(trim((string) $validated['email'])),
            'job_title' => isset($validated['job_title']) && trim((string) $validated['job_title']) !== ''
                ? trim((string) $validated['job_title'])
                : null,
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = (string) $validated['password'];
        }

        if ($isLockedAdmin) {
            $payload['role'] = UserRole::Admin;
            $payload['is_active'] = true;
            $payload['allowed_pages'] = null;
        } else {
            $requestedRole = isset($validated['role']) ? UserRole::tryFrom((string) $validated['role']) : null;
            $payload['role'] = ($requestedRole !== null && $requestedRole !== UserRole::Admin)
                ? $requestedRole
                : ($user->role === UserRole::Admin ? UserRole::ExecutiveViewer : $user->role);
            $payload['is_active'] = $request->boolean('is_active', false);
            $payload['allowed_pages'] = array_values(array_unique($validated['allowed_pages'] ?? []));
        }

        $user->update($payload);

        return redirect()
            ->route('users.index')
            ->with('status', sprintf('تم تحديث بيانات وصلاحيات "%s" بنجاح.', $user->name));
    }

    public function updatePermissions(Request $request, User $user): RedirectResponse
    {
        if ($user->isProtectedAdmin() || $user->id === $request->user()?->id || $user->isAdmin()) {
            $user->update([
                'role' => UserRole::Admin,
                'is_active' => true,
                'allowed_pages' => null,
            ]);

            return redirect()
                ->route('users.index')
                ->with('status', sprintf('حساب "%s" هو مدير النظام ويحتفظ بالصلاحية الكاملة لجميع الصفحات.', $user->name));
        }

        $validated = $request->validate([
            'allowed_pages' => ['nullable', 'array'],
            'allowed_pages.*' => ['string', Rule::in(SystemPages::keys())],
        ]);

        $allowedPages = array_values(array_unique($validated['allowed_pages'] ?? []));

        $user->update([
            'allowed_pages' => $allowedPages,
        ]);

        return redirect()
            ->route('users.index')
            ->with('status', sprintf('تم حفظ صلاحيات الصفحات للمستخدم "%s" (%d صفحة).', $user->name, count($allowedPages)));
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->isProtectedAdmin() || $user->id === $request->user()?->id || $user->isAdmin()) {
            return redirect()
                ->route('users.index')
                ->with('error', 'لا يمكن حذف حساب مدير النظام الرئيسي (هيثم).');
        }

        $name = $user->name;
        $user->delete();

        return redirect()
            ->route('users.index')
            ->with('status', sprintf('تم حذف المستخدم "%s" بنجاح.', $name));
    }
}
