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
                    <label class="form-label" for="personalized_message">Short personalized message</label>
                    <textarea class="form-control @error('personalized_message') is-invalid @enderror" rows="3" id="personalized_message" name="personalized_message" maxlength="5000">{{ old('personalized_message',$page->personalized_message) }}</textarea>
                    @error('personalized_message')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div class="stat-mini mt-1">Shown above the answers below.</div>
                </div>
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
