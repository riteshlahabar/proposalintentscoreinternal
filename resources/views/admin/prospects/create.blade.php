@extends('admin.layouts.app')
@section('title',$prospect->exists?'Edit Details':'Create Smart Link')
@section('page_title',$prospect->exists?'Edit Details':'Create Smart Link')
@section('page_subtitle','One form creates the prospect, the Smart Page and a unique Smart Link.')
@section('page_actions')
<a class="btn btn-light border" href="{{ route('admin.smart-links.index') }}"><i class="ri-arrow-left-line me-1"></i>Back</a>
@endsection

@section('content')
@php($page = $prospect->exists ? $prospect->smartPage : null)
<form method="post" action="{{ $prospect->exists ? route('admin.prospects.update',$prospect) : route('admin.prospects.store') }}" class="card" enctype="multipart/form-data">
    <div class="card-body">
        @csrf
        @if($prospect->exists)@method('PUT')@endif

        <div class="form-section">
            <h6>Prospect information</h6>
            <div class="row g-3">
                <div class="col-md-6"><label class="form-label required">Business name</label><input class="form-control" name="business_name" value="{{ old('business_name',$prospect->business_name) }}" required></div>
                <div class="col-md-6"><label class="form-label">Contact name</label><input class="form-control" name="contact_name" value="{{ old('contact_name',$prospect->contact_name) }}"></div>
                <div class="col-md-6"><label class="form-label">Website</label><input class="form-control" name="website" value="{{ old('website',$prospect->website) }}" placeholder="https://"></div>
                <div class="col-md-6"><label class="form-label">Email</label><input class="form-control" type="email" name="email" value="{{ old('email',$prospect->email) }}"></div>
                <div class="col-md-6"><label class="form-label">Phone</label><input class="form-control" name="phone" value="{{ old('phone',$prospect->phone) }}" placeholder="Country code + number"></div>
                <div class="col-md-6"><label class="form-label">Industry</label><input class="form-control" name="industry" value="{{ old('industry',$prospect->industry) }}" placeholder="Pet Grooming"></div>
                @foreach(\App\Models\SmartLink\Prospect::ADDRESS_FIELDS as $field => $label)
                <div class="col-md-6">
                    <label class="form-label" for="{{ $field }}">{{ $label }}</label>
                    <input class="form-control @error($field) is-invalid @enderror" id="{{ $field }}" name="{{ $field }}" value="{{ old($field,$prospect->$field) }}" @if($field==='pincode') inputmode="numeric" maxlength="6" @endif>
                    @error($field)<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                @endforeach
            </div>
        </div>

        <div class="form-section">
            <h6>Sales information</h6>
            <div class="row g-3">
                <div class="col-md-6"><label class="form-label">Offer</label><input class="form-control" name="offer" value="{{ old('offer',$prospect->offer) }}" placeholder="What you are pitching"></div>
                <div class="col-md-6">
                    <label class="form-label">Salesperson</label>
                    <select class="form-select" name="salesperson_id" @disabled(auth()->user()->role==='salesperson')>
                        <option value="">Me ({{ auth()->user()->name }})</option>
                        @foreach($users as $u)<option value="{{ $u->id }}" @selected(old('salesperson_id',$prospect->salesperson_id)==$u->id)>{{ $u->name }}</option>@endforeach
                    </select>
                </div>
                @if(!$prospect->exists)
                <div class="col-12">
                    <label class="form-label">Short personalized message</label>
                    <textarea class="form-control" rows="4" name="personalized_message" placeholder="Shown above the answers in the Your business section.">{{ old('personalized_message') }}</textarea>
                </div>
                @endif
            </div>
        </div>

        <div class="form-section">
            <h6>Smart Page template</h6>
            <div class="row g-3">
                @foreach($templates as $t)
                <div class="col-md-6">
                    <label class="section-sort-row w-100" style="grid-template-columns:28px 1fr;cursor:pointer">
                        <input type="radio" name="template_id" value="{{ $t->id }}" class="form-check-input" @checked(old('template_id',$page?->template_id ?? $templates->first()->id)==$t->id) required>
                        <span>
                            <span class="section-name d-block">{{ $t->name }}</span>
                            <span class="stat-mini">{{ $t->description }}</span>
                            <span class="stat-mini d-block mt-1">{{ collect($t->sections)->map(fn($s)=>\App\Models\SmartLink\SmartPageTemplate::sectionLabel($s))->join(' · ') }}</span>
                        </span>
                    </label>
                </div>
                @endforeach
            </div>
        </div>

        <div class="form-section">
            <h6>Website demo <span class="text-danger">*</span></h6>
            <div class="stat-mini mb-2">Upload an HTML page or enter a link. If you give both, the HTML page is shown.</div>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="html_page">Upload HTML page</label>
                    <input class="form-control @error('html_page') is-invalid @enderror" type="file" id="html_page" name="html_page" accept=".html,.htm">
                    @error('html_page')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    @if($page?->html_path)
                        @php($htmlUrl = $page->smartLink->htmlPageUrl())
                        <div class="mt-2 d-flex align-items-center gap-2">
                            <a class="text-break" href="{{ $htmlUrl }}" target="_blank" rel="noopener">{{ $htmlUrl }}</a>
                            <button type="button" class="action-btn flex-shrink-0" title="Copy link" aria-label="Copy link" data-copy="{{ $htmlUrl }}"><i class="ri-file-copy-line"></i></button>
                        </div>
                        <div class="stat-mini mt-1">This page is uploaded. Choose a file only to replace it.</div>
                    @else
                        <div class="stat-mini mt-1">One .html file, up to 5 MB, with its CSS and images inside it.</div>
                    @endif
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="link_url">Link</label>
                    <input class="form-control @error('link_url') is-invalid @enderror" type="url" id="link_url" name="link_url" value="{{ old('link_url',$page?->link_url) }}" placeholder="https://" maxlength="500">
                    @error('link_url')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
        </div>

        @if(!$prospect->exists)
            @include('admin.prospects.content-fields')
        @endif

        <div class="text-end">
            <button class="btn btn-primary px-4">{{ $prospect->exists ? 'Save changes' : 'Create Smart Link' }}</button>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>document.querySelector('.is-invalid')?.scrollIntoView({block:'center'});</script>
@endpush
