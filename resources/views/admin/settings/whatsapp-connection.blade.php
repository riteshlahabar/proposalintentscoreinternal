@inject('whatsApp', 'App\Services\Common\WhatsAppService')
{{-- QR code for the number that sends booking messages. --}}
<div class="card mt-3">
    <div class="card-header"><strong>WhatsApp connection</strong></div>
    <div class="card-body text-center" id="whatsapp-connection" data-url="{{ route('admin.whatsapp.connection') }}">
        <div data-wa-status>Checking...</div>
        <img data-wa-qr alt="WhatsApp QR code" width="260" height="260" class="mt-2" hidden>
        <div class="stat-mini mt-2" data-wa-help hidden>On the phone that will send messages, open WhatsApp &gt; Linked devices &gt; Link a device, then scan this code.</div>
        <div class="text-danger mt-2" data-wa-error role="alert" hidden></div>
        @if($whatsApp->isConfigured())
        <div class="d-flex flex-wrap justify-content-center gap-2 mt-3">
            <button type="button" class="btn btn-light border" data-wa-refresh><i class="ri-refresh-line me-1"></i>Refresh</button>
            <button type="button" class="btn btn-outline-primary" data-wa-action="{{ route('admin.whatsapp.restart') }}" data-wa-busy="Restarting..."><i class="ri-restart-line me-1"></i>Restart</button>
            <button type="button" class="btn btn-outline-danger" data-wa-action="{{ route('admin.whatsapp.logout') }}" data-wa-busy="Logging out..." data-wa-ask="Log out WhatsApp? Booking messages will stop until you scan the QR code again."><i class="ri-logout-box-r-line me-1"></i>Logout</button>
        </div>
        @endif
    </div>
</div>
@push('scripts')
<script>
(function () {
    var box = document.getElementById('whatsapp-connection');
    var status = box.querySelector('[data-wa-status]');
    var qr = box.querySelector('[data-wa-qr]');
    var help = box.querySelector('[data-wa-help]');
    var error = box.querySelector('[data-wa-error]');
    var buttons = box.querySelectorAll('button');
    var timer = null;
    var turn = 0;       // an answer from an older turn is ignored
    var quickChecks = 0; // after Restart or Logout, look for the new state sooner

    function setBusy(busy) {
        buttons.forEach(function (b) { b.disabled = busy; });
    }

    function showError(message) {
        error.textContent = message;
        error.hidden = !message;
    }

    function start(text) {
        clearTimeout(timer);
        setBusy(true);
        showError('');
        status.textContent = text;
        qr.hidden = help.hidden = true;
        return ++turn;
    }

    function nextDelay(d) {
        if (d.connected) { return 60000; }
        return !d.qr && quickChecks-- > 0 ? 3000 : 8000;
    }

    function check() {
        var mine = ++turn;
        clearTimeout(timer);

        fetch(box.dataset.url, { headers: { Accept: 'application/json' } })
            .then(function (r) { if (!r.ok) { throw new Error(); } return r.json(); })
            .then(function (d) {
                if (mine !== turn) { return; }
                status.textContent = d.connected ? 'Connected: ' + (d.number || 'WhatsApp') : (d.message || 'Not connected. Scan this QR code.');
                qr.hidden = help.hidden = !d.qr;
                if (d.qr) { qr.src = d.qr; }
                setBusy(false);
                if (d.configured) { timer = setTimeout(check, nextDelay(d)); }
            })
            .catch(function () {
                if (mine !== turn) { return; }
                status.textContent = 'Could not check the connection. Refresh the page to try again.';
                setBusy(false);
            });
    }

    function run(button) {
        if (button.dataset.waAsk && !confirm(button.dataset.waAsk)) { return; }
        start(button.dataset.waBusy);

        fetch(button.dataset.waAction, {
            method: 'POST',
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content }
        })
            .then(function (r) {
                if (r.ok) { return; }
                if (r.status === 419 || r.status === 401) { throw new Error('Your login has expired. Reload the page and sign in again.'); }
                if (r.status === 429) { throw new Error('Too many tries. Wait a minute, then try again.'); }
                return r.json().catch(function () { return {}; }).then(function (d) {
                    throw new Error(r.status === 502 && d.message ? d.message : 'That did not work. Please try again.');
                });
            })
            .catch(function (e) { showError(e instanceof TypeError ? 'No connection. Check your internet and try again.' : e.message); })
            .then(function () { quickChecks = 10; check(); });
    }

    box.querySelectorAll('[data-wa-refresh]').forEach(function (b) {
        b.addEventListener('click', function () { start('Checking...'); check(); });
    });
    box.querySelectorAll('[data-wa-action]').forEach(function (b) {
        b.addEventListener('click', function () { run(b); });
    });

    check();
})();
</script>
@endpush
