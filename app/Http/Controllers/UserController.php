<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\AuditEvent;
use App\Enums\UserRole;
use App\Http\Requests\Users\StoreUserRequest;
use App\Http\Requests\Users\UpdateUserRequest;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\SystemPages;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', User::class);

        $users = User::query()
            ->orderByRaw("CASE WHEN LOWER(email) = 'admin@fleet.local' THEN 0 WHEN role = 'admin' THEN 1 ELSE 2 END")
            ->orderBy('id')
            ->get();

        return view('users.index', [
            'users' => $users,
            'systemPages' => SystemPages::all(),
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        Gate::authorize('create', User::class);

        $validated = $request->validated();
        $allowedPages = array_values(array_unique($validated['allowed_pages'] ?? []));
        $pagePermissions = SystemPages::sanitizePermissions($validated['page_permissions'] ?? null);
        $name = trim((string) $validated['name']);

        $slug = Str::slug($name);
        $generatedEmail = sprintf(
            '%s-%s@users.fleet.local',
            $slug !== '' ? $slug : 'user',
            Str::lower(Str::random(6)),
        );

        $user = new User([
            'name' => $name,
            'email' => $generatedEmail,
            'password' => (string) $validated['password'],
            'job_title' => isset($validated['job_title']) && trim((string) $validated['job_title']) !== ''
                ? trim((string) $validated['job_title'])
                : null,
            'role' => UserRole::ExecutiveViewer,
            'is_active' => $request->boolean('is_active', true),
            'allowed_pages' => $allowedPages,
            'page_permissions' => $pagePermissions === [] ? null : $pagePermissions,
        ]);
        $user->email_verified_at = now();
        $user->save();

        $this->recordAudit($request, AuditEvent::Created, $user->id, null, [
            'name' => $user->name,
            'is_active' => $user->is_active,
            'allowed_pages' => $allowedPages,
            'page_permissions' => $pagePermissions,
        ]);

        return redirect()
            ->route('users.index')
            ->with('status', sprintf('تم إنشاء حساب المستخدم "%s" بصلاحية الوصول إلى %d صفحة بنجاح.', $user->name, count($allowedPages)));
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        Gate::authorize('update', $user);

        $validated = $request->validated();
        $isLockedAdmin = $user->isProtectedAdmin() || $user->id === $request->user()?->id;

        $oldValues = [
            'name' => $user->name,
            'job_title' => $user->job_title,
            'is_active' => $user->is_active,
            'allowed_pages' => $user->allowed_pages,
            'page_permissions' => $user->page_permissions,
        ];

        $payload = [
            'name' => trim((string) $validated['name']),
            'job_title' => isset($validated['job_title']) && trim((string) $validated['job_title']) !== ''
                ? trim((string) $validated['job_title'])
                : null,
        ];

        $passwordChanged = ! empty($validated['password']);
        if ($passwordChanged) {
            $payload['password'] = (string) $validated['password'];
        }

        if ($isLockedAdmin) {
            $payload['role'] = UserRole::Admin;
            $payload['is_active'] = true;
            $payload['allowed_pages'] = null;
            $payload['page_permissions'] = null;
        } else {
            $payload['role'] = UserRole::ExecutiveViewer;
            $payload['is_active'] = $request->boolean('is_active', false);
            $payload['allowed_pages'] = array_values(array_unique($validated['allowed_pages'] ?? []));

            $pagePermissions = SystemPages::sanitizePermissions($validated['page_permissions'] ?? null);
            $payload['page_permissions'] = $pagePermissions === [] ? null : $pagePermissions;
        }

        $user->update($payload);

        if ((! $isLockedAdmin && (! $user->is_active || $passwordChanged)) || ($passwordChanged && $user->id !== $request->user()?->id)) {
            $this->revokeUserSessions($user);
        }

        $this->recordAudit($request, AuditEvent::Updated, $user->id, $oldValues, [
            'name' => $user->name,
            'job_title' => $user->job_title,
            'is_active' => $user->is_active,
            'allowed_pages' => $user->allowed_pages,
            'page_permissions' => $user->page_permissions,
            'password_changed' => $passwordChanged,
        ]);

        return redirect()
            ->route('users.index')
            ->with('status', sprintf('تم تحديث بيانات وصلاحيات "%s" بنجاح.', $user->name));
    }

    public function updatePermissions(Request $request, User $user): RedirectResponse
    {
        if ($user->isProtectedAdmin() || $user->id === $request->user()?->id) {
            return redirect()
                ->route('users.index')
                ->with('status', sprintf('حساب "%s" هو مدير النظام ويحتفظ بالصلاحية الكاملة لجميع الصفحات.', $user->name));
        }

        Gate::authorize('updatePermissions', $user);

        $validated = $request->validate([
            'allowed_pages' => ['nullable', 'array'],
            'allowed_pages.*' => ['string', Rule::in(SystemPages::keys())],
            'page_permissions' => ['nullable', 'array'],
            'page_permissions.*' => ['nullable', 'array'],
        ]);

        $oldPages = $user->allowed_pages;
        $oldPermissions = $user->page_permissions;
        $allowedPages = array_values(array_unique($validated['allowed_pages'] ?? []));

        $pagePermissions = SystemPages::sanitizePermissions($validated['page_permissions'] ?? null);

        $user->update([
            'role' => UserRole::ExecutiveViewer,
            'allowed_pages' => $allowedPages,
            'page_permissions' => $pagePermissions === [] ? null : $pagePermissions,
        ]);

        $this->recordAudit($request, AuditEvent::Updated, $user->id, [
            'allowed_pages' => $oldPages,
            'page_permissions' => $oldPermissions,
        ], [
            'allowed_pages' => $allowedPages,
            'page_permissions' => $pagePermissions,
        ]);

        return redirect()
            ->route('users.index')
            ->with('status', sprintf('تم حفظ صلاحيات الصفحات للمستخدم "%s" (%d صفحة).', $user->name, count($allowedPages)));
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        if ($user->isProtectedAdmin() || $user->id === $request->user()?->id) {
            return redirect()
                ->route('users.index')
                ->with('error', 'لا يمكن تعطيل حساب مدير النظام الرئيسي أو حسابك الحالي.');
        }

        Gate::authorize('toggleActive', $user);

        $previousState = (bool) $user->is_active;
        $nextState = ! $previousState;

        $user->update(['is_active' => $nextState]);

        if (! $nextState) {
            $this->revokeUserSessions($user);
        }

        $this->recordAudit($request, AuditEvent::Updated, $user->id, ['is_active' => $previousState], ['is_active' => $nextState]);

        return redirect()
            ->route('users.index')
            ->with('status', $nextState
                ? sprintf('تم تفعيل حساب المستخدم "%s" بنجاح.', $user->name)
                : sprintf('تم تعطيل حساب المستخدم "%s" وإلغاء جلساته النشطة فوراً.', $user->name));
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->isProtectedAdmin() || $user->id === $request->user()?->id) {
            return redirect()
                ->route('users.index')
                ->with('error', 'لا يمكن حذف حساب مدير النظام الرئيسي (هيثم) أو الحساب الذي تستخدمه حالياً.');
        }

        Gate::authorize('delete', $user);

        $deletedSnapshot = [
            'id' => $user->id,
            'name' => $user->name,
            'job_title' => $user->job_title,
            'allowed_pages' => $user->allowed_pages,
        ];

        $this->revokeUserSessions($user);
        $this->recordAudit($request, AuditEvent::Deleted, $user->id, $deletedSnapshot, null);

        $user->forceDelete();

        return redirect()
            ->route('users.index')
            ->with('status', sprintf('تم حذف المستخدم "%s" وإنهاء جميع جلساته بنجاح.', $deletedSnapshot['name']));
    }

    private function revokeUserSessions(User $user): void
    {
        if (config('session.driver') === 'database' && Schema::hasTable('sessions')) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }
    }

    /**
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    private function recordAudit(
        Request $request,
        AuditEvent $event,
        int $targetUserId,
        ?array $oldValues,
        ?array $newValues,
    ): void {
        if (! AuditLog::$recordingEnabled) {
            return;
        }

        AuditLog::query()->create([
            'user_id' => $request->user()?->id,
            'auditable_type' => User::class,
            'auditable_id' => $targetUserId,
            'event' => $event->value,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => $request->ip(),
        ]);
    }
}
