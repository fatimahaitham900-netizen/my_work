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
        return (bool) $this->user()?->isAdmin();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var User|null $target */
        $target = $this->route('user');

        return [
            'name' => ['required', 'string', 'max:120', Rule::unique('users', 'name')->ignore($target?->id)->whereNull('deleted_at')],
            'password' => ['nullable', 'string', 'min:6', 'max:120'],
            'job_title' => ['nullable', 'string', 'max:120'],
            'is_active' => ['sometimes', 'boolean'],
            'allowed_pages' => ['nullable', 'array'],
            'allowed_pages.*' => ['string', Rule::in(SystemPages::keys())],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.unique' => 'اسم المستخدم مسجل مسبقاً، يرجى اختيار اسم آخر.',
        ];
    }
}
