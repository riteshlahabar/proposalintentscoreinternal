<?php

namespace App\Http\Controllers\Admin\User;

use App\Actions\User\ImportUsers;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Repositories\User\RoleRepository;
use App\Services\Common\UploadService;
use App\Services\ImportExport\CsvService;
use App\Services\User\RoleAssignmentService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(
        private readonly CsvService $csv,
        private readonly UploadService $upload,
        private readonly RoleAssignmentService $roleAssignment,
    ) {
    }

    public function index(Request $request, RoleRepository $roles): View
    {
        $users = $this->filteredQuery($request)
            ->with('roleRecord')
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'roles' => $roles->all(),
            'manageable' => $users->getCollection()
                ->filter(fn (User $user) => $this->roleAssignment->canManage($request->user(), $user))
                ->pluck('id'),
        ]);
    }

    public function create(): View
    {
        return view('admin.users.form', [
            'user' => new User,
            'roles' => $this->roleAssignment->assignableRoles(auth()->user()),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateData($request);
        $data['password'] = $request->validate([
            'password' => ['required', 'string', 'min:8', 'max:255'],
        ])['password'];

        if ($request->hasFile('photo')) {
            $data['photo'] = $this->upload->store($request->file('photo'), 'users');
        }

        User::create($data);

        return redirect()->route('admin.users.index')->with('success', 'User created.');
    }

    public function edit(User $user): View
    {
        $this->authorizeManage($user);

        return view('admin.users.form', [
            'user' => $user,
            'roles' => $this->roleAssignment->assignableRoles(auth()->user(), $user),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->authorizeManage($user);
        $data = $this->validateData($request, $user);

        if ($user->id === auth()->id() && ($data['status'] ?? 'active') !== 'active') {
            return back()->withErrors(['status' => 'You cannot deactivate your own account.']);
        }

        if ($request->filled('password')) {
            $request->validate(['password' => ['string', 'min:8', 'max:255']]);
            $data['password'] = $request->string('password')->toString();
        }

        if ($request->hasFile('photo')) {
            $this->upload->delete($user->photo);
            $data['photo'] = $this->upload->store($request->file('photo'), 'users');
        }

        $user->update($data);

        return back()->with('success', 'User updated.');
    }

    public function destroy(User $user): RedirectResponse
    {
        $this->authorizeManage($user);
        abort_if($user->id === auth()->id(), 422, 'You cannot delete your own account.');

        $this->upload->delete($user->photo);
        $user->delete();

        return back()->with('success', 'User deleted.');
    }

    public function export(Request $request)
    {
        $rows = $this->filteredQuery($request)->get()->map(fn (User $user) => [
            $user->name,
            $user->email,
            $user->phone,
            $user->role,
            $user->status,
        ]);

        return $this->csv->download(
            'users-'.now()->format('Ymd-His').'.csv',
            ['name', 'email', 'phone', 'role', 'status'],
            $rows,
        );
    }

    public function import(Request $request, ImportUsers $import): RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:5120']]);
        $count = $import->handle($this->csv->read($request->file('file')), $request->user());

        return back()->with(
            'success',
            "Imported {$count} users. Set a password manually before enabling newly imported accounts."
        );
    }

    private function filteredQuery(Request $request): Builder
    {
        $query = User::query();

        if ($request->filled('q')) {
            $term = $request->string('q')->toString();
            $query->where(fn (Builder $builder) => $builder
                ->where('name', 'like', "%{$term}%")
                ->orWhere('email', 'like', "%{$term}%")
                ->orWhere('phone', 'like', "%{$term}%"));
        }

        foreach (['role', 'status'] as $field) {
            if ($request->filled($field)) {
                $query->where($field, $request->input($field));
            }
        }

        return $query;
    }

    private function validateData(Request $request, ?User $user = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'email' => [
                'required',
                'email',
                'max:180',
                Rule::unique('users', 'email')->ignore($user?->id),
            ],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', 'string', Rule::in($this->roleAssignment->assignableRoles(auth()->user(), $user)->pluck('slug'))],
            'status' => ['required', 'in:active,inactive'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ]);
    }

    /** Stops a non-admin from reaching an admin or a user with more menus than they have. */
    private function authorizeManage(User $user): void
    {
        abort_unless($this->roleAssignment->canManage(auth()->user(), $user), 403);
    }
}
