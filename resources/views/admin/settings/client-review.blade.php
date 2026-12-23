@extends('admin.layouts.app')
@section('title','Client Review')
@section('page_title','Client Review')
@section('page_subtitle','Shown in the Client perspective section of the client page.')
@section('content')
<form class="card" method="post" action="{{ route('admin.settings.client-review.update') }}" novalidate>
    @csrf @method('PUT')
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label required" for="review">Review</label>
                <textarea class="form-control @error('review') is-invalid @enderror" id="review" name="review" rows="4" maxlength="1000">{{ old('review',$review['review'] ?? '') }}</textarea>
                @error('review')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label required" for="client_name">Client name</label>
                <input class="form-control @error('client_name') is-invalid @enderror" id="client_name" name="client_name" maxlength="100" value="{{ old('client_name',$review['client_name'] ?? '') }}">
                @error('client_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label" for="designation">Designation</label>
                <input class="form-control @error('designation') is-invalid @enderror" id="designation" name="designation" maxlength="100" value="{{ old('designation',$review['designation'] ?? '') }}">
                @error('designation')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label" for="company_name">Company name</label>
                <input class="form-control @error('company_name') is-invalid @enderror" id="company_name" name="company_name" maxlength="150" value="{{ old('company_name',$review['company_name'] ?? '') }}">
                @error('company_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>
        <div class="stat-mini mt-2">Leave everything empty to hide this section on client pages.</div>
        <div class="text-end mt-3"><button class="btn btn-primary">Save review</button></div>
    </div>
</form>
@endsection
@push('scripts')
<script>document.querySelector('.is-invalid')?.scrollIntoView({block:'center'});</script>
@endpush
