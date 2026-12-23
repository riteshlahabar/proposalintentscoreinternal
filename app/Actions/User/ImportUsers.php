<?php

namespace App\Actions\User;

use App\Models\User;
use App\Services\User\RoleAssignmentService;
use Illuminate\Support\Str;

/** Creates and updates users from CSV rows, within what the importing user may manage. */
class ImportUsers
{
    public function __construct(private readonly RoleAssignmentService $roleAssignment)
    {
    }

    public function handle(iterable $rows, User $actor): int
    {
        $count = 0;

        foreach ($rows as $row) {
            if (empty($row['email']) || empty($row['name'])) {
                continue;
            }

            $email = mb_substr(trim((string) $row['email']), 0, 180);
            if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                continue;
            }

            $user = User::firstOrNew(['email' => $email]);
            if ($user->exists && ! $this->roleAssignment->canManage($actor, $user)) {
                continue;
            }

            $role = $this->roleFor($row, $user, $actor);
            if ($role === null) {
                continue;
            }

            $status = $user->exists && in_array($row['status'] ?? $user->status, ['active', 'inactive'], true)
                ? ($row['status'] ?? $user->status)
                : 'inactive';

            $user->fill([
                'name' => mb_substr($row['name'], 0, 180),
                'phone' => isset($row['phone']) ? mb_substr($row['phone'], 0, 30) : null,
                'role' => $role,
                'status' => $status,
            ]);

            if (! $user->exists) {
                // Newly imported accounts remain inactive until an admin sets a password manually.
                $user->password = Str::random(40);
            }

            $user->save();
            $count++;
        }

        return $count;
    }

    /**
     * The requested role when the importer may give it. Otherwise an existing user keeps
     * their role and a new one becomes a salesperson; null skips the row.
     */
    private function roleFor(array $row, User $user, User $actor): ?string
    {
        $allowed = $this->roleAssignment->assignableRoles($actor, $user)->pluck('slug');

        foreach ([$row['role'] ?? null, $user->exists ? $user->role : 'salesperson'] as $slug) {
            if ($allowed->containsStrict($slug)) {
                return $slug;
            }
        }

        return null;
    }
}
