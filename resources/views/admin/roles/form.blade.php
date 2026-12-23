@extends('admin.layouts.app')
@section('title',$role->exists?'Edit Role':'Add Role')
@section('page_title',$role->exists?'Edit Role':'Add Role')
@section('page_subtitle','Users with this role see and open only the menus ticked here. The Dashboard is always included.')
@section('page_actions')
<a class="btn btn-light border" href="{{ route('admin.roles.index') }}"><i class="ri-arrow-left-line me-1"></i>Back</a>
@endsection

@section('content')
@php($selected = session()->hasOldInput() ? (array) old('menus', []) : ($role->exists ? $role->menuKeys() : []))
@php($menuError = $errors->first('menus') ?: $errors->first('menus.*'))
<form class="card" method="post" action="{{ $role->exists ? route('admin.roles.update',$role) : route('admin.roles.store') }}" novalidate>
    @csrf
    @if($role->exists)@method('PUT')@endif
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label required" for="name">Name</label>
                <input class="form-control @error('name') is-invalid @enderror" id="name" name="name" maxlength="80" value="{{ old('name',$role->name) }}">
                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label required" for="status">Status</label>
                <select class="form-select @error('status') is-invalid @enderror" id="status" name="status">
                    @foreach(['active' => 'Active', 'inactive' => 'Inactive'] as $value => $label)
                        <option value="{{ $value }}" @selected(old('status',$role->status ?: 'active')===$value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12">
                <div class="form-label required">Menus</div>
                <div class="row g-3">
                    @foreach($choices as $group => $items)
                        <div class="col-md-6">
                            <div class="border rounded p-3 h-100" data-menu-group>
                                <div class="form-check border-bottom pb-2 mb-2">
                                    <input class="form-check-input" type="checkbox" id="all-{{ $loop->index }}" data-select-all>
                                    <label class="form-check-label fw-semibold" for="all-{{ $loop->index }}">{{ $group }} (select all)</label>
                                </div>
                                @foreach($items as $key => $label)
                                    <div class="form-check">
                                        <input class="form-check-input {{ $menuError ? 'is-invalid' : '' }}" type="checkbox" name="menus[]" id="menu-{{ $key }}" value="{{ $key }}" @checked(in_array($key,$selected,true))>
                                        <label class="form-check-label" for="menu-{{ $key }}">{{ $label }}</label>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
                @if($menuError)<div class="invalid-feedback d-block">{{ $menuError }}</div>@endif
            </div>
        </div>
        <div class="text-end mt-3"><button class="btn btn-primary">Save role</button></div>
    </div>
</form>
@endsection
@push('scripts')
<script>
document.querySelectorAll('[data-menu-group]').forEach(function (group) {
    var all = group.querySelector('[data-select-all]');
    var boxes = Array.from(group.querySelectorAll('input[name="menus[]"]'));
    function sync() {
        var ticked = boxes.filter(function (box) { return box.checked; }).length;
        all.checked = ticked === boxes.length;
        all.indeterminate = ticked > 0 && ticked < boxes.length;
    }
    all.addEventListener('change', function () { boxes.forEach(function (box) { box.checked = all.checked; }); });
    boxes.forEach(function (box) { box.addEventListener('change', sync); });
    sync();
});
var invalid = document.querySelector('.is-invalid');
if (invalid) { invalid.scrollIntoView({block: 'center'}); invalid.focus({preventScroll: true}); }
</script>
@endpush
