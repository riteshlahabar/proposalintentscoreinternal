@extends('admin.layouts.app')
@section('title','Booking Slots')
@section('page_title','Booking Slots')
@section('page_subtitle','Days and times clients can book a meeting. All times are India time (IST).')
@php
    // After a refused save, empty boxes must stay empty, so the saved values are not mixed in.
    $value = fn (string $key) => session()->hasOldInput() ? old($key) : $slots[$key];
    $days = (array) $value('days');
    $times = \App\Support\BookingSlots::timeOptions();
    $defaults = ['start' => '11:00', 'end' => '18:00', 'break_start' => '13:00', 'break_end' => '14:00']; // where the clock opens when empty
    $timeFields = ['start' => 'Start time', 'end' => 'End time', 'break_start' => 'Break start', 'break_end' => 'Break end'];
@endphp
@section('content')
<form class="card" method="post" action="{{ route('admin.settings.booking-slots.update') }}" id="bookingSlots" data-today="{{ now(\App\Support\BookingSlots::TIMEZONE)->format('Y-m-d') }}" data-closed="{{ json_encode(array_values((array) $value('closed_dates'))) }}" novalidate>
    @csrf @method('PUT')
    <div class="card-body">
        <div class="row g-4">
            <div class="col-lg-6">
                <div class="row g-3">
                    <div class="col-12">
                        <div class="form-label required" id="daysLabel">Working days</div>
                        <div class="d-flex flex-wrap gap-3 @error('days') is-invalid @enderror @error('days.*') is-invalid @enderror" role="group" aria-labelledby="daysLabel">
                            @foreach(\App\Support\BookingSlots::DAYS as $number => $name)
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="day{{ $number }}" name="days[]" value="{{ $number }}" @checked(in_array($number, $days))>
                                    <label class="form-check-label" for="day{{ $number }}">{{ $name }}</label>
                                </div>
                            @endforeach
                        </div>
                        @if($errors->has('days') || $errors->has('days.*'))<div class="invalid-feedback">{{ $errors->first('days') ?: $errors->first('days.*') }}</div>@endif
                    </div>
                    @foreach($timeFields as $field => $label)
                        <div class="col-6">
                            @php
                                $time = is_string($value($field)) && isset($times[$value($field)]) ? $value($field) : '';
                                $empty = str_starts_with($field, 'break') ? 'No break' : '';
                            @endphp
                            <label class="form-label @unless($empty) required @endunless" for="{{ $field }}Clock">{{ $label }}</label>
                            <input type="hidden" id="{{ $field }}" name="{{ $field }}" value="{{ $time }}">
                            <button type="button" class="form-control clock-field @error($field) is-invalid @enderror" id="{{ $field }}Clock" data-clock="{{ $defaults[$field] }}" data-clock-empty="{{ $empty }}"><span>{{ $times[$time] ?? ($empty ?: 'Choose') }}</span><i class="ri-time-line"></i></button>
                            @error($field)<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    @endforeach
                    <div class="col-6">
                        <label class="form-label required" for="length">Slot length</label>
                        <select class="form-select @error('length') is-invalid @enderror" id="length" name="length">
                            @foreach(\App\Support\BookingSlots::LENGTHS as $minutes)
                                <option value="{{ $minutes }}" @selected($value('length') == $minutes)>{{ $minutes }} minutes</option>
                            @endforeach
                        </select>
                        @error('length')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="form-label">Calendar</div>
                <div class="slot-calendar @error('closed_dates') is-invalid @enderror @error('closed_dates.*') is-invalid @enderror">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <button class="btn btn-sm btn-light" type="button" id="previousMonth" aria-label="Previous month"><i class="ri-arrow-left-s-line"></i></button>
                        <strong id="monthName" aria-live="polite"></strong>
                        <button class="btn btn-sm btn-light" type="button" id="followingMonth" aria-label="Next month"><i class="ri-arrow-right-s-line"></i></button>
                    </div>
                    <div class="slot-calendar-days" id="calendarDays"></div>
                </div>
                @if($errors->has('closed_dates') || $errors->has('closed_dates.*'))<div class="invalid-feedback">{{ $errors->first('closed_dates') ?: $errors->first('closed_dates.*') }}</div>@endif
                <div class="stat-mini mt-2">Click a date to close it (holiday). Click it again to open it.</div>
                <div class="mt-1" id="closedList"></div>
                <div id="closedInputs"></div>
            </div>
            <div class="col-12">
                <div class="form-label">Slots clients will see <span id="slotCount"></span></div>
                <div class="d-flex flex-wrap gap-2" id="slotPreview" aria-live="polite"></div>
            </div>
        </div>
        <div class="text-end mt-3"><button class="btn btn-primary">Save slots</button></div>
    </div>
</form>
@include('admin.partials.clock-picker')
@endsection
@push('scripts')
<script src="@assetv('js/clock-picker.js')"></script>
<script src="@assetv('js/booking-slots.js')"></script>
@endpush
