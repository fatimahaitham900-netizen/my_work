<?php

declare(strict_types=1);

namespace App\Http\Requests\Users;

use App\Enums\UserRole;
use App\Support\SystemPages;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUserRequest extends FormRequest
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
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:150', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:6', 'max:120'],
            'job_title' => ['nullable', 'string', 'max:120'],
            'role' => ['required', Rule::in([
                UserRole::ExecutiveViewer->value,
                UserRole::FleetSupervisor->value,
                UserRole::OperationsManager->value,
            ])],
            'is_active' => ['sometimes', 'boolean'],
            'allowed_pages' => ['nullable', 'array'],
            'allowed_pages.*' => ['string', Rule::in(SystemPages::keys())],
        ];
    }
}
