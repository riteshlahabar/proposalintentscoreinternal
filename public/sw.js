/* Browser notifications only. No fetch handler and no caching, so pages load as usual. */
self.addEventListener('push', (event) => {
    let message;
    try {
        message = event.data.json();
    } catch (e) {
        return;
    }

    event.waitUntil(self.registration.showNotification(message.title, {
        body: message.body,
        icon: '/images/app-icon-192.png',
        tag: message.tag,
        renotify: true,
        data: { url: message.url }
    }));
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();

    const url = new URL((event.notification.data && event.notification.data.url) || '/admin', self.location.origin);
    if (url.origin !== self.location.origin) {
        return;
    }

    // Focus a tab already on this page. Other tabs are left alone: they may hold an unsaved form.
    event.waitUntil(
        self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((tabs) => {
            const open = tabs.find((tab) => new URL(tab.url).pathname === url.pathname);
            return open ? open.focus() : self.clients.openWindow(url.href);
        })
    );
});
