@extends('admin.layouts.app')
@section('title','Why Choose Us Page')
@section('page_title','Why Choose Us Page')
@section('page_subtitle','Opens from the Why Choose Us link in the client page footer.')
@section('content')
<form class="card" method="post" action="{{ route('admin.settings.why-choose-us.update') }}" novalidate>
    @csrf @method('PUT')
    <div class="card-body">
        @if($page)
            <div class="mb-3"><a href="{{ route('why-choose-us') }}" target="_blank" rel="noopener"><i class="ri-external-link-line me-1"></i>{{ route('why-choose-us') }}</a></div>
        @endif
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label required" for="heading">Page heading</label>
                <input class="form-control @error('heading') is-invalid @enderror" id="heading" name="heading" maxlength="150" value="{{ old('heading',$page['heading'] ?? '') }}">
                @error('heading')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label required" for="intro">Introduction</label>
                <textarea class="form-control @error('intro') is-invalid @enderror" id="intro" name="intro" rows="3" maxlength="1000">{{ old('intro',$page['intro'] ?? '') }}</textarea>
                @error('intro')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            @for($i = 0; $i < \App\Support\WhyChooseUs::POINTS; $i++)
                <div class="col-md-6">
                    <label class="form-label" for="point_title_{{ $i }}">Point {{ $i + 1 }}</label>
                    <input class="form-control @error("points.$i.title") is-invalid @enderror" id="point_title_{{ $i }}" name="points[{{ $i }}][title]" maxlength="100" placeholder="Title" value="{{ old("points.$i.title",$page['points'][$i]['title'] ?? '') }}">
                    @error("points.$i.title")<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <textarea class="form-control mt-2 @error("points.$i.text") is-invalid @enderror" name="points[{{ $i }}][text]" rows="3" maxlength="500" placeholder="Details" aria-label="Point {{ $i + 1 }} details">{{ old("points.$i.text",$page['points'][$i]['text'] ?? '') }}</textarea>
                    @error("points.$i.text")<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            @endfor
            <div class="col-md-6">
                <label class="form-label" for="why_choose_us_url">Or use a link</label>
                <input type="url" class="form-control @error('why_choose_us_url') is-invalid @enderror" id="why_choose_us_url" name="why_choose_us_url" maxlength="500" placeholder="https://" value="{{ old('why_choose_us_url',$link) }}">
                @error('why_choose_us_url')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <div class="stat-mini mt-1">Used only when the page above is empty. With both empty, the footer link is hidden.</div>
            </div>
        </div>
        <div class="text-end mt-3"><button class="btn btn-primary">Save page</button></div>
    </div>
</form>
@endsection
@push('scripts')
<script>document.querySelector('.is-invalid')?.scrollIntoView({block:'center'});</script>
@endpush
