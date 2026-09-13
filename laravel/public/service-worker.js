self.addEventListener('install', () => {
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(self.clients.claim());
});

self.addEventListener('push', (event) => {
    let payload = {};

    if (event.data) {
        try {
            payload = event.data.json();
        } catch (error) {
            payload = { body: event.data.text() };
        }
    }

    const title = payload.title || 'New AI chat request';
    const options = { ...payload };
    delete options.title;

    event.waitUntil((async () => {
        if (options.tag) {
            const existingNotifications = await self.registration.getNotifications({ tag: options.tag });
            existingNotifications.forEach((notification) => notification.close());
        }

        await self.registration.showNotification(title, options);
    })());
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();

    const fallbackUrl = new URL('/customer/live-chats?activeTab=ai', self.location.origin);
    let targetUrl;

    try {
        targetUrl = new URL(event.notification.data?.url || fallbackUrl.href, self.location.origin);
        if (targetUrl.origin !== self.location.origin) {
            targetUrl = fallbackUrl;
        }
    } catch (error) {
        targetUrl = fallbackUrl;
    }

    event.waitUntil(
        (async () => {
            const windowClients = await clients.matchAll({ type: 'window', includeUncontrolled: true });
            const liveChatClient = windowClients.find((client) => {
                try {
                    return new URL(client.url).pathname === targetUrl.pathname;
                } catch (error) {
                    return false;
                }
            });

            if (liveChatClient) {
                try {
                    const navigatedClient = liveChatClient.url === targetUrl.href
                        ? liveChatClient
                        : await liveChatClient.navigate(targetUrl.href);

                    if (navigatedClient) {
                        return navigatedClient.focus();
                    }
                } catch (error) {
                    // Opening a new window below is safer than leaving the click inert.
                }
            }

            return clients.openWindow(targetUrl.href);
        })()
    );
});
