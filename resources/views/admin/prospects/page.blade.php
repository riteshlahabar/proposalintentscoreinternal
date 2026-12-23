@extends('admin.layouts.app')
@section('title','Edit Page Content')
@section('page_title','Edit Page Content')
@section('page_subtitle','Edit what '.$prospect->business_name.' sees on their page.')
@section('page_actions')
<div class="toolbar-actions">
    <a class="btn btn-light border" href="{{ route('admin.smart-links.index') }}"><i class="ri-arrow-left-line me-1"></i>Back</a>
    @if($page->smartLink)<a class="btn btn-light border" href="{{ $page->smartLink->publicUrl() }}" target="_blank" rel="noopener"><i class="ri-eye-line me-1"></i>Preview</a>@endif
</div>
@endsection

@section('content')
<form method="post" action="{{ route('admin.prospects.page.update',$prospect) }}" class="card">
    <div class="card-body">
        @csrf @method('PUT')

        <div class="form-section">
            <h6>Page</h6>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label required" for="status">Page status</label>
                    <select class="form-select" id="status" name="status">
                        <option value="published" @selected(old('status',$page->status)==='published')>Published</option>
                        <option value="draft" @selected(old('status',$page->status)==='draft')>Draft (link shows 404)</option>
                    </select>
                </div>
            </div>
        </div>

        @include('admin.prospects.content-fields')

        <div class="text-end"><button class="btn btn-primary px-4">Save page content</button></div>
    </div>
</form>
@endsection

@push('scripts')
<script>document.querySelector('.is-invalid')?.scrollIntoView({block:'center'});</script>
@endpush
