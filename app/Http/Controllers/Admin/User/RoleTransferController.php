<?php

namespace App\Http\Controllers\Admin\User;

use App\Actions\User\ImportRoles;
use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Repositories\User\RoleRepository;
use App\Services\ImportExport\CsvService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** CSV import and export of roles. */
class RoleTransferController extends Controller
{
    public function __construct(private readonly CsvService $csv)
    {
    }

    public function export(RoleRepository $roles): StreamedResponse
    {
        return $this->csv->download(
            'roles-'.now()->format('Ymd-His').'.csv',
            ['name', 'slug', 'menus', 'status'],
            $roles->all()->map(fn (Role $role) => [$role->name, $role->slug, implode('|', $role->menuKeys()), $role->status]),
        );
    }

    public function import(Request $request, ImportRoles $import): RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:5120']]);
        $result = $import->handle($this->csv->read($request->file('file')));

        return back()
            ->with('success', "Imported {$result['count']} roles.")
            ->withErrors($result['errors']);
    }
}
