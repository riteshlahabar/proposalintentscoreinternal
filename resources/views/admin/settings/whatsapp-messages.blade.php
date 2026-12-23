{{-- Our own number and the texts sent for a new booking. --}}
<form class="card mt-3" method="post" action="{{ route('admin.settings.whatsapp.update') }}" novalidate>
    @csrf @method('PUT')
    <div class="card-header"><strong>Booking messages</strong></div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label" for="booking_alert_whatsapp">Our WhatsApp number</label>
                <input type="tel" class="form-control @error('booking_alert_whatsapp') is-invalid @enderror" id="booking_alert_whatsapp" name="booking_alert_whatsapp" maxlength="20" placeholder="919876543210" value="{{ old('booking_alert_whatsapp',$alertNumber) }}">
                @error('booking_alert_whatsapp')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <div class="stat-mini mt-1">With country code. Leave empty to send only to the client.</div>
            </div>
            <div class="col-md-6 d-none d-md-block"></div>
            <div class="col-md-6">
                <label class="form-label required" for="booking_message_client">Message to client</label>
                <textarea class="form-control @error('booking_message_client') is-invalid @enderror" id="booking_message_client" name="booking_message_client" rows="8" maxlength="1000">{{ old('booking_message_client',$clientMessage) }}</textarea>
                @error('booking_message_client')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label required" for="booking_message_alert">Message to our number</label>
                <textarea class="form-control @error('booking_message_alert') is-invalid @enderror" id="booking_message_alert" name="booking_message_alert" rows="8" maxlength="1000">{{ old('booking_message_alert',$alertMessage) }}</textarea>
                @error('booking_message_alert')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>
        <div class="stat-mini mt-2">These words are replaced when the message is sent: <b>{name}</b> client name, <b>{business}</b> client business name, <b>{whatsapp}</b> client WhatsApp number, <b>{date_time}</b> meeting date and time.</div>
        <div class="text-end mt-3"><button class="btn btn-primary">Save</button></div>
    </div>
</form>
@push('scripts')
<script>
(function () {
    var field = document.querySelector('.is-invalid');
    if (!field) { return; }

    // The QR code loads later and pushes this form down, so scroll again until the user takes over.
    var watch = new ResizeObserver(function () { field.scrollIntoView({ block: 'center' }); });
    var stop = function () { watch.disconnect(); };
    watch.observe(document.getElementById('whatsapp-connection'));
    ['wheel', 'touchstart', 'mousedown', 'keydown'].forEach(function (e) { addEventListener(e, stop, { once: true, passive: true }); });
    setTimeout(stop, 10000);
})();
</script>
@endpush
