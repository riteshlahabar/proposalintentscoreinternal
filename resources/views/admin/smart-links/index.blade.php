@extends('admin.layouts.app')
@section('title','All Smart Links')
@section('page_title','All Smart Links')
@section('page_subtitle','Every Smart Link with its details. Edit the details or the page content from here.')
@section('page_actions')
@if(auth()->user()->canOpen('admin.prospects.create'))
<a class="btn btn-primary" href="{{ route('admin.prospects.create') }}"><i class="ri-add-line me-1"></i>Create Smart Link</a>
@endif
@endsection

@php
$columns = [
    'business_name' => 'Business name', 'contact_name' => 'Contact name', 'phone' => 'Phone', 'email' => 'Email',
    'website' => 'Website', 'industry' => 'Industry', 'address' => 'Address', 'offer' => 'Offer',
    'salesperson' => 'Salesperson', 'template' => 'Template', '' => 'Smart link', ' ' => 'HTML page', '  ' => 'Added link',
    'page_status' => 'Page status', 'created_at' => 'Created date',
];
@endphp

@section('content')
<form class="filter-panel" method="get">
    <div class="row g-2">
        <div class="col-lg-6"><input class="form-control" name="q" value="{{ request('q') }}" placeholder="Search business, contact, phone, email, industry or address"></div>
        <div class="col-lg-3 d-flex gap-1">
            <button class="btn btn-primary flex-fill">Search</button>
            <a class="btn btn-light border" href="{{ route('admin.smart-links.index') }}">Reset</a>
        </div>
    </div>
</form>

<div class="card table-card">
    <div class="table-responsive">
        <table class="table smart-links-table">
            <thead><tr>
                @foreach($columns as $key => $label)
                    <th>
                        @if(trim($key))
                            <a href="{{ request()->fullUrlWithQuery(['sort' => $key, 'direction' => $sort === $key && $direction === 'asc' ? 'desc' : 'asc', 'page' => null]) }}">{{ $label }}@if($sort === $key) <i class="{{ $direction === 'asc' ? 'ri-arrow-up-s-line' : 'ri-arrow-down-s-line' }}"></i>@endif</a>
                        @else
                            {{ $label }}
                        @endif
                    </th>
                @endforeach
                <th class="actions">Action</th>
            </tr></thead>
            <tbody>
            @forelse($prospects as $p)
                @php($page = $p->smartPage)
                @php($url = $p->smartLink->publicUrl())
                <tr>
                    <td class="fw-semibold">{{ $p->business_name }}</td>
                    @foreach([$p->contact_name, $p->phone, $p->email, $p->website, $p->industry, $p->fullAddress(), $p->offer] as $value)
                        <td title="{{ $value }}">{{ $value ?: '—' }}</td>
                    @endforeach
                    <td>{{ $p->salesperson?->name ?: '—' }}</td>
                    <td>{{ $page?->template?->name ?: '—' }}</td>
                    <td title="{{ $url }}"><button type="button" class="action-btn" title="Copy Smart Link" aria-label="Copy Smart Link" data-copy="{{ $url }}"><i class="ri-file-copy-line"></i></button> {{ $url }}</td>
                    <td>{{ $page?->html_path ? 'Yes' : 'No' }}</td>
                    <td title="{{ $page?->link_url }}">@if($page?->link_url)<a href="{{ $page->link_url }}" target="_blank" rel="noopener">{{ $page->link_url }}</a>@else — @endif</td>
                    <td><span class="badge-soft {{ $page?->status === 'published' ? 'soft-green' : 'soft-gray' }}">{{ ucfirst($page?->status ?: 'draft') }}</span></td>
                    <td>{{ $p->created_at?->timezone('Asia/Kolkata')->format('d/m/Y') }}</td>
                    <td class="actions">
                        <a class="action-btn" href="{{ $url }}" target="_blank" rel="noopener" title="View" aria-label="View"><i class="ri-eye-line"></i></a>
                        <a class="action-btn" href="{{ route('admin.prospects.edit',$p) }}" title="Edit Details" aria-label="Edit Details"><i class="ri-edit-line"></i></a>
                        <a class="action-btn" href="{{ route('admin.prospects.page.edit',$p) }}" title="Edit Page Content" aria-label="Edit Page Content"><i class="ri-layout-4-line"></i></a>
                        <form class="d-inline" method="post" action="{{ route('admin.prospects.destroy',$p) }}">@csrf @method('DELETE')
                            <button class="action-btn" title="Delete" aria-label="Delete" data-confirm="Delete {{ $p->business_name }}? The client's link will stop working."><i class="ri-delete-bin-line"></i></button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="16"><div class="empty-state"><i class="ri-links-line"></i><div class="mt-2">No Smart Links found.</div></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-3 pb-2">{{ $prospects->links() }}</div>
</div>
@endsection
