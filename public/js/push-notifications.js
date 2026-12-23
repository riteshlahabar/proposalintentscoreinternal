/* The "Allow notifications" button. Loaded only when the server has its keys. */
(function () {
    'use strict';

    const button = document.querySelector('[data-push-key]');
    if (!button || !('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) {
        return;
    }

    const key = button.dataset.pushKey;
    const message = document.querySelector('[data-push-message]');
    const BLOCKED = 'Notifications are blocked in this browser. Click the icon at the left of the address bar (or open the browser\'s site settings), set Notifications to Allow, then refresh this page.';

    function say(text) {
        message.querySelector('[data-push-text]').textContent = text;
        message.hidden = false;
    }

    function keyBytes() {
        const text = atob(key.replace(/-/g, '+').replace(/_/g, '/'));
        return Uint8Array.from(text, (char) => char.charCodeAt(0));
    }

    function madeWithOurKey(subscription) {
        const used = subscription.options && subscription.options.applicationServerKey;
        return !used || new Uint8Array(used).join() === keyBytes().join();
    }

    async function save(method, body) {
        const response = await fetch(button.dataset.pushUrl, {
            method: method,
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify(body)
        });
        if (!response.ok) {
            throw new Error('Not saved: ' + response.status);
        }
    }

    async function turnOn() {
        await navigator.serviceWorker.register('/sw.js');
        const worker = await navigator.serviceWorker.ready;
        let subscription = await worker.pushManager.getSubscription();

        if (subscription && !madeWithOurKey(subscription)) {
            await subscription.unsubscribe();
            subscription = null;
        }
        if (!subscription) {
            subscription = await worker.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: keyBytes() });
        }

        // Sent with the logout form, so this device stops getting notifications.
        document.querySelectorAll('[data-push-logout]').forEach((input) => { input.value = subscription.endpoint; });

        if (button.dataset.pushSaved !== subscription.endpoint) {
            const keys = subscription.toJSON().keys;
            const encodings = PushManager.supportedContentEncodings || [];
            await save('POST', {
                endpoint: subscription.endpoint,
                p256dh: keys.p256dh,
                auth: keys.auth,
                content_encoding: encodings.includes('aes128gcm') ? 'aes128gcm' : 'aesgcm'
            });
            button.dataset.pushSaved = subscription.endpoint;
        }
        button.hidden = true;
    }

    button.addEventListener('click', async () => {
        message.hidden = true;
        // Asked first and directly on the click: iPhone refuses it otherwise.
        const permission = await Notification.requestPermission();

        if (permission === 'denied') {
            say(BLOCKED);
        } else if (permission === 'granted') {
            button.disabled = true;
            try {
                await turnOn();
                say('Notifications are on for this device.');
            } catch (e) {
                say('Could not turn on notifications. Please try again.');
            }
            button.disabled = false;
        }
    });

    message.querySelector('[data-push-close]').addEventListener('click', () => { message.hidden = true; });

    if (Notification.permission === 'granted') {
        // Already allowed, for example before a logout: turn it on again without asking.
        turnOn().catch(() => { button.hidden = false; });
        return;
    }

    button.hidden = false;
    if (button.dataset.pushSaved) {
        // Allowed earlier and since taken back in the browser.
        save('DELETE', { endpoint: button.dataset.pushSaved }).catch(() => {});
    }
})();
