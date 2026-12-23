<?php

namespace App\Http\Requests\Admin\User;

use App\Models\Role;
use App\Support\AdminMenu;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class RoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    public function rules(): array
    {
        return self::roleRules($this->route('role'));
    }

    public function messages(): array
    {
        return self::roleMessages();
    }

    /** Shared with the CSV import, where a new role may bring its own slug. */
    public static function roleRules(?Role $role = null, ?string $newSlug = null): array
    {
        return [
            'name' => [
                'bail', 'required', 'string', 'max:80',
                Rule::unique('roles', 'name')->ignore($role?->id),
                // Only a new role gets its slug from the name.
                function (string $attribute, string $value, Closure $fail) use ($role, $newSlug) {
                    $slug = $newSlug ?? self::slugFor($value);

                    if (! $role && $slug === '') {
                        $fail('Enter a name with English letters or numbers.');
                    } elseif (! $role && Role::where('slug', $slug)->exists()) {
                        $fail('A role with this name already exists.');
                    }
                },
            ],
            'status' => ['required', 'in:active,inactive'],
            'menus' => ['required', 'array'],
            'menus.*' => ['string', Rule::in(AdminMenu::keys())],
        ];
    }

    public static function roleMessages(): array
    {
        return [
            'name.required' => 'Enter the role name.',
            'name.max' => 'The role name must be 80 characters or shorter.',
            'name.unique' => 'A role with this name already exists.',
            'status.required' => 'Choose a status.',
            'status.in' => 'Status must be active or inactive.',
            'menus.required' => 'Select at least one menu.',
            'menus.*.in' => 'Unknown menu: :input.',
        ];
    }

    /** The value kept in users.role, which holds 40 characters. */
    public static function slugFor(string $name): string
    {
        return trim(mb_substr(Str::slug($name, '_'), 0, 40), '_');
    }
}
