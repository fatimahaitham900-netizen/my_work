<?php

declare(strict_types=1);

namespace App\Http\Requests\Users;

use App\Models\User;
use App\Support\SystemPages;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var User|null $target */
        $target = $this->route('user');
        $actor = $this->user();

        if (! $actor || ! $actor->is_active || ! $actor->isAdmin()) {
            return false;
        }

        if ($target?->isProtectedAdmin()) {
            return $actor->id === $target->id;
        }

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var User|null $target */
        $target = $this->route('user');

        $nameRules = ['required', 'string', 'max:120'];
        if (! $target?->isProtectedAdmin() || trim((string) $this->input('name')) !== $target->name) {
            $nameRules[] = Rule::unique('users', 'name')->ignore($target?->id)->whereNull('deleted_at');
        }

        return [
            'name' => $nameRules,
            'password' => ['nullable', 'string', 'min:6', 'max:120', 'confirmed'],
            'job_title' => ['nullable', 'string', 'max:120'],
            'is_active' => ['sometimes', 'boolean'],
            'allowed_pages' => ['nullable', 'array'],
            'allowed_pages.*' => ['string', Rule::in(SystemPages::keys())],
            'page_permissions' => ['nullable', 'array'],
            'page_permissions.*' => ['nullable', 'array'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'يرجى إدخال اسم المستخدم.',
            'name.unique' => 'اسم المستخدم مسجل مسبقاً، يرجى اختيار اسم آخر.',
            'password.min' => 'يجب أن تكون كلمة المرور الجديدة 6 أحرف على الأقل.',
            'password.confirmed' => 'كلمة المرور وتأكيد كلمة المرور غير متطابقتين.',
        ];
    }
}
