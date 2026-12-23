{{-- QR code for the number that sends booking messages. --}}
<div class="card mt-3">
    <div class="card-header"><strong>WhatsApp connection</strong></div>
    <div class="card-body text-center" id="whatsapp-connection" data-url="{{ route('admin.whatsapp.connection') }}">
        <div data-wa-status>Checking...</div>
        <img data-wa-qr alt="WhatsApp QR code" width="260" height="260" class="mt-2" hidden>
        <div class="stat-mini mt-2" data-wa-help hidden>On the phone that will send messages, open WhatsApp &gt; Linked devices &gt; Link a device, then scan this code.</div>
    </div>
</div>
@push('scripts')
<script>
(function () {
    var box = document.getElementById('whatsapp-connection');
    var status = box.querySelector('[data-wa-status]');
    var qr = box.querySelector('[data-wa-qr]');
    var help = box.querySelector('[data-wa-help]');

    function check() {
        fetch(box.dataset.url, { headers: { Accept: 'application/json' } })
            .then(function (r) { if (!r.ok) { throw new Error(); } return r.json(); })
            .then(function (d) {
                status.textContent = d.connected ? 'Connected: ' + (d.number || 'WhatsApp') : (d.message || 'Not connected. Scan this QR code.');
                qr.hidden = help.hidden = !d.qr;
                if (d.qr) { qr.src = d.qr; }
                if (d.configured) { setTimeout(check, d.connected ? 60000 : 8000); }
            })
            .catch(function () { status.textContent = 'Could not check the connection. Refresh the page to try again.'; });
    }

    check();
})();
</script>
@endpush
