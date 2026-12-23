/* Round clock for time fields: choose the hour, then the minutes, then AM or PM.
   Each [data-clock] button shows the time; the hidden field before it holds "HH:MM" (24 hour). */
(() => {
    const dialog = document.getElementById('clockPicker');
    const part = name => dialog.querySelector(`[data-clock-${name}]`);
    const face = part('face'), hand = part('hand');
    const pad = number => String(number).padStart(2, '0');
    let button = null, mode = 'hour', hour = 11, minute = 0, half = 'AM';

    const numbers = [...Array(12).keys()].map(step => {
        const number = document.createElement('button');
        const angle = step * Math.PI / 6;
        number.type = 'button';
        number.style.left = `${50 + 40 * Math.sin(angle)}%`;
        number.style.top = `${50 - 40 * Math.cos(angle)}%`;
        number.addEventListener('click', () => {
            if (mode === 'hour') {
                hour = step || 12;
                mode = 'minute';
            } else {
                minute = step * 5;
            }
            draw();
        });
        return face.appendChild(number);
    });

    function draw() {
        const chosen = mode === 'hour' ? hour % 12 : minute / 5;
        part('hour').textContent = hour;
        part('minute').textContent = pad(minute);
        part('hour').classList.toggle('on', mode === 'hour');
        part('minute').classList.toggle('on', mode === 'minute');
        dialog.querySelectorAll('[data-clock-half]').forEach(choice => {
            choice.classList.toggle('on', choice.dataset.clockHalf === half);
            choice.setAttribute('aria-pressed', choice.dataset.clockHalf === half);
        });
        numbers.forEach((number, step) => {
            number.textContent = mode === 'hour' ? step || 12 : pad(step * 5);
            number.classList.toggle('on', step === chosen);
            number.setAttribute('aria-label', mode === 'hour' ? `${step || 12} o'clock` : `${step * 5} minutes`);
        });
        hand.style.transform = `rotate(${chosen * 30}deg)`;
    }

    function open(clicked) {
        button = clicked;
        const [hours, minutes] = (button.previousElementSibling.value || button.dataset.clock).split(':').map(Number);
        hour = hours % 12 || 12;
        minute = minutes;
        half = hours < 12 ? 'AM' : 'PM';
        mode = 'hour';
        part('title').textContent = document.querySelector(`label[for="${button.id}"]`).textContent;
        part('clear').hidden = !button.dataset.clockEmpty;
        draw();
        dialog.showModal();
    }

    function save(value, text) {
        const field = button.previousElementSibling;
        field.value = value;
        button.querySelector('span').textContent = text;
        dialog.close();
        field.dispatchEvent(new Event('change', { bubbles: true }));
    }

    document.querySelectorAll('[data-clock]').forEach(field => field.addEventListener('click', () => open(field)));
    part('hour').addEventListener('click', () => { mode = 'hour'; draw(); });
    part('minute').addEventListener('click', () => { mode = 'minute'; draw(); });
    dialog.querySelectorAll('[data-clock-half]').forEach(choice => choice.addEventListener('click', () => { half = choice.dataset.clockHalf; draw(); }));
    part('ok').addEventListener('click', () => save(`${pad(hour % 12 + (half === 'PM' ? 12 : 0))}:${pad(minute)}`, `${hour}:${pad(minute)} ${half}`));
    part('clear').addEventListener('click', () => save('', button.dataset.clockEmpty));
    part('cancel').addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', event => { if (event.target === dialog) dialog.close(); });
})();
