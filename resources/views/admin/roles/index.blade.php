@extends('admin.layouts.app')
@section('title','Roles')
@section('page_title','Roles')
@section('page_subtitle','Choose which menus each role can open, then give the role to users in Sales Team.')
@section('page_actions')
<x-admin.data-tools :import-route="route('admin.roles.import')" :export-route="route('admin.roles.export')" :create-route="route('admin.roles.create')" create-label="Add role"/>
@endsection

@section('content')
<div class="card table-card">
    <div class="table-responsive">
        <table class="table">
            <thead><tr>
                @foreach(['name' => 'Role', '' => 'Menus', 'users_count' => 'Users', 'status' => 'Status'] as $key => $label)
                    <th>
                        @if($key)
                            <a class="text-reset text-decoration-none" href="{{ request()->fullUrlWithQuery(['sort' => $key, 'direction' => $sort === $key && $direction === 'asc' ? 'desc' : 'asc', 'page' => null]) }}">{{ $label }}@if($sort === $key) <i class="{{ $direction === 'asc' ? 'ri-arrow-up-s-line' : 'ri-arrow-down-s-line' }}"></i>@endif</a>
                        @else
                            {{ $label }}
                        @endif
                    </th>
                @endforeach
                <th class="text-end">Action</th>
            </tr></thead>
            <tbody>
            @foreach($roles as $role)
                @php($active = $role->isActive())
                <tr>
                    <td><strong>{{ $role->name }}</strong><div class="stat-mini">{{ $role->slug }}</div></td>
                    <td>{{ $role->isAdmin() ? 'All menus' : (collect($role->menuKeys())->map(fn ($key) => $menus[$key]['label'])->join(', ') ?: '—') }}</td>
                    <td>{{ $role->users_count }}</td>
                    <td><x-admin.status-badge :value="$active ? 'active' : 'inactive'"/></td>
                    <td class="text-end text-nowrap">
                        @unless($role->isAdmin())
                            <form class="d-inline" method="post" action="{{ route('admin.roles.status',$role) }}">@csrf @method('PUT')
                                <button class="action-btn" role="switch" aria-checked="{{ $active ? 'true' : 'false' }}" title="{{ $active ? 'Make inactive' : 'Make active' }}" aria-label="{{ $role->name }} active" @if($active && $role->users_count) data-confirm="Switch off {{ $role->name }}? Its {{ $role->users_count }} user(s) will not be able to use the portal." @endif><i class="{{ $active ? 'ri-toggle-fill text-success' : 'ri-toggle-line' }}"></i></button>
                            </form>
                            <a class="action-btn" href="{{ route('admin.roles.edit',$role) }}" title="Edit" aria-label="Edit"><i class="ri-edit-line"></i></a>
                            <form class="d-inline" method="post" action="{{ route('admin.roles.destroy',$role) }}">@csrf @method('DELETE')
                                <button class="action-btn" title="Delete" aria-label="Delete" data-confirm="Delete the role {{ $role->name }}?"><i class="ri-delete-bin-line"></i></button>
                            </form>
                        @endunless
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="px-3 pb-2">{{ $roles->links() }}</div>
</div>
@endsection
