{{-- One clock for all [data-clock] fields on the page; see js/clock-picker.js. --}}
<dialog class="clock-picker" id="clockPicker" aria-labelledby="clockTitle">
    <div class="clock-body">
        <strong id="clockTitle" data-clock-title></strong>
        <div class="clock-time">
            <button type="button" data-clock-hour aria-label="Choose the hour"></button><b>:</b><button type="button" data-clock-minute aria-label="Choose the minutes"></button>
            <div class="clock-half"><button type="button" data-clock-half="AM">AM</button><button type="button" data-clock-half="PM">PM</button></div>
        </div>
        <div class="clock-face" data-clock-face><i class="clock-hand" data-clock-hand></i></div>
        <div class="d-flex gap-2 mt-3">
            <button type="button" class="btn btn-light border me-auto" data-clock-clear>No break</button>
            <button type="button" class="btn btn-light border ms-auto" data-clock-cancel>Cancel</button>
            <button type="button" class="btn btn-primary" data-clock-ok>OK</button>
        </div>
    </div>
</dialog>
