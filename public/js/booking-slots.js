/* Settings > Booking Slots: closed dates calendar and a preview of the slots before saving. */
(() => {
    const form = document.getElementById('bookingSlots');
    const today = form.dataset.today;
    const closed = new Set(JSON.parse(form.dataset.closed).filter(date => /^\d{4}-\d{2}-\d{2}$/.test(date) && date >= today));
    const field = id => document.getElementById(id);
    const pad = number => String(number).padStart(2, '0');
    const minutes = time => Number(time.slice(0, 2)) * 60 + Number(time.slice(3));
    const label = minute => `${Math.floor(minute / 60) % 12 || 12}:${pad(minute % 60)} ${minute < 720 ? 'AM' : 'PM'}`;
    const [thisYear, thisMonth] = today.split('-').map(Number);
    let year = thisYear, month = thisMonth - 1;

    const add = (parent, tag, className, text) => {
        const element = document.createElement(tag);
        element.className = className;
        element.textContent = text;
        return parent.appendChild(element);
    };

    function drawCalendar() {
        const days = field('calendarDays');
        const working = [...form.querySelectorAll('[name="days[]"]:checked')].map(box => Number(box.value));
        const first = new Date(year, month, 1);
        days.replaceChildren();
        field('monthName').textContent = first.toLocaleDateString('en-IN', { month: 'long', year: 'numeric' });
        field('previousMonth').disabled = year === thisYear && month === thisMonth - 1;
        ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'].forEach(name => add(days, 'span', '', name));
        for (let blank = 0; blank < first.getDay(); blank++) add(days, 'span', '', '');

        for (let day = 1; day <= new Date(year, month + 1, 0).getDate(); day++) {
            const date = `${year}-${pad(month + 1)}-${pad(day)}`;
            const works = working.includes(new Date(year, month, day).getDay() || 7);
            const isClosed = works && closed.has(date);
            const button = add(days, 'button', isClosed ? 'closed' : works ? '' : 'off', day);
            button.type = 'button';
            button.disabled = date < today || !works;
            button.setAttribute('aria-pressed', isClosed);
            button.setAttribute('aria-label', `${date.split('-').reverse().join('/')}${isClosed ? ', closed' : works ? ', open' : ', not a working day'}`);
            button.addEventListener('click', () => {
                closed.has(date) ? closed.delete(date) : closed.add(date);
                drawCalendar();
                field('calendarDays').querySelectorAll('button')[day - 1].focus();
            });
        }

        const dates = [...closed].sort();
        field('closedList').textContent = dates.length ? `Closed dates: ${dates.map(date => date.split('-').reverse().join('/')).join(', ')}` : '';
        field('closedInputs').replaceChildren(...dates.map(date => Object.assign(document.createElement('input'), { type: 'hidden', name: 'closed_dates[]', value: date })));
    }

    /* Same steps as App\Support\BookingSlots: from the start time, and again from the end of the break. */
    function slots() {
        const [start, end, breakStart, breakEnd] = ['start', 'end', 'break_start', 'break_end'].map(id => field(id).value);
        const length = Number(field('length').value);
        if (!start || !end || !breakStart !== !breakEnd) return [];
        if (breakStart && (breakStart < start || breakEnd <= breakStart || breakEnd > end)) return [];

        const found = [];
        for (const [from, to] of breakStart ? [[start, breakStart], [breakEnd, end]] : [[start, end]]) {
            for (let minute = minutes(from); minute + length <= minutes(to); minute += length) found.push(label(minute));
        }
        return found;
    }

    function drawSlots() {
        const preview = field('slotPreview'), found = slots();
        preview.replaceChildren();
        field('slotCount').textContent = `(${found.length})`;
        found.forEach(slot => add(preview, 'span', 'slot-preview', slot));
        if (!found.length) add(preview, 'span', 'text-danger', 'No slots with these times. Check the start, end, break and slot length.');
    }

    const move = step => {
        const next = new Date(year, month + step, 1);
        year = next.getFullYear();
        month = next.getMonth();
        drawCalendar();
    };
    field('previousMonth').addEventListener('click', () => move(-1));
    field('followingMonth').addEventListener('click', () => move(1));
    form.addEventListener('change', () => { drawCalendar(); drawSlots(); });

    drawCalendar();
    drawSlots();
    form.querySelector('.is-invalid')?.scrollIntoView({ block: 'center' });
})();
