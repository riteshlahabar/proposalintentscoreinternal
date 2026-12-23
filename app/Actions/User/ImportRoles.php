<?php

namespace App\Actions\User;

use App\Http\Requests\Admin\User\RoleRequest;
use App\Models\Role;
use App\Repositories\User\RoleRepository;
use Illuminate\Support\Facades\Validator;

/** Creates and updates roles from CSV rows. A row that breaks any rule is skipped whole. */
class ImportRoles
{
    public function __construct(private readonly RoleRepository $roles)
    {
    }

    /** @return array{count: int, errors: list<string>} */
    public function handle(iterable $rows): array
    {
        $count = 0;
        $errors = [];

        foreach ($rows as $row) {
            $error = $this->importRow($row);

            if ($error === null) {
                $count++;
            } else {
                $errors[] = ($row['name'] ?? '') === '' ? "Row without a name skipped: {$error}" : "{$row['name']} skipped: {$error}";
            }
        }

        return ['count' => $count, 'errors' => $errors];
    }

    /** Null when the row was saved, otherwise why it was not. */
    private function importRow(array $row): ?string
    {
        $name = trim((string) ($row['name'] ?? ''));
        $slug = trim((string) ($row['slug'] ?? ''));
        $role = $this->roles->find($slug, $name);

        if ($role?->isAdmin()) {
            return 'the Admin role cannot be changed.';
        }

        $newSlug = RoleRequest::slugFor($slug !== '' ? $slug : $name);
        $menus = preg_split('/[|,]/', (string) ($row['menus'] ?? ''));

        $validator = Validator::make([
            'name' => $name,
            'status' => trim((string) ($row['status'] ?? '')) ?: ($role?->status ?? 'active'),
            'menus' => array_values(array_unique(array_filter(array_map('trim', $menus)))),
        ], RoleRequest::roleRules($role, $newSlug), RoleRequest::roleMessages());

        if ($validator->fails()) {
            return $validator->errors()->first();
        }

        $role ??= new Role(['slug' => $newSlug]);
        $role->fill($validator->validated())->save();

        return null;
    }
}
