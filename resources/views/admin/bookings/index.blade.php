@extends('admin.layouts.app')
@section('title','Client Meetings')
@section('page_title','Client Meetings')
@section('page_subtitle','Online meetings booked by clients from their Smart Page.')

@section('content')
<form class="filter-panel" method="get">
    <div class="row g-2">
        <div class="col-lg-6"><input class="form-control" name="q" value="{{ request('q') }}" placeholder="Search business, client name or WhatsApp number"></div>
        <div class="col-lg-3 d-flex gap-1">
            <button class="btn btn-primary flex-fill">Search</button>
            <a class="btn btn-light border" href="{{ route('admin.bookings.index') }}">Reset</a>
        </div>
    </div>
</form>

<div class="card table-card">
    <div class="table-responsive">
        <table class="table smart-links-table">
            <thead><tr>
                @foreach(['business_name' => 'Business name', 'name' => 'Client name', 'whatsapp' => 'WhatsApp number', 'starts_at' => 'Meeting date', 0 => 'Meeting time', 'created_at' => 'Booked on'] as $key => $label)
                    <th>
                        @if($key)
                            <a href="{{ request()->fullUrlWithQuery(['sort' => $key, 'direction' => $sort === $key && $direction === 'asc' ? 'desc' : 'asc', 'page' => null]) }}">{{ $label }}@if($sort === $key) <i class="{{ $direction === 'asc' ? 'ri-arrow-up-s-line' : 'ri-arrow-down-s-line' }}"></i>@endif</a>
                        @else
                            {{ $label }}
                        @endif
                    </th>
                @endforeach
            </tr></thead>
            <tbody>
            @forelse($bookings as $booking)
                <tr>
                    <td class="fw-semibold">{{ $booking->prospect->business_name }}</td>
                    <td>{{ $booking->name }}</td>
                    <td><a href="https://wa.me/{{ $booking->whatsapp }}" target="_blank" rel="noopener">{{ $booking->whatsapp }}</a></td>
                    <td>{{ $booking->starts_at->timezone('Asia/Kolkata')->format('d/m/Y') }}</td>
                    <td>{{ $booking->starts_at->timezone('Asia/Kolkata')->format('h:i A') }}</td>
                    <td>{{ $booking->created_at->timezone('Asia/Kolkata')->format('d/m/Y h:i A') }}</td>
                </tr>
            @empty
                <tr><td colspan="6"><div class="empty-state"><i class="ri-calendar-line"></i><div class="mt-2">No bookings yet.</div></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-3 pb-2">{{ $bookings->links() }}</div>
</div>
@endsection
