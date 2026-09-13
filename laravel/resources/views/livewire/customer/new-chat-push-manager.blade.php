<li class="nav-item" title="New chat push notifications">
    @if($enabled)
        <button type="button" class="nav-link btn btn-link" id="new-chat-push-permission" aria-label="Enable push notifications" onclick="window.enableNewChatPushNotifications?.()">
            <i class="far fa-bell text-warning"></i>
        </button>
    @endif

    @script
    <script>
        const vapidPublicKey = @js($vapidPublicKey);
        const pushEnabled = @js($enabled);
        const subscribeUrl = @js(route('customer.push-subscriptions.store'));
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
        const deviceKeyStorageKey = 'new-chat-push-device-key';

        const getDeviceKey = () => {
            try {
                let deviceKey = window.localStorage.getItem(deviceKeyStorageKey);
                if (!deviceKey) {
                    deviceKey = window.crypto?.randomUUID?.()
                        || Array.from(window.crypto.getRandomValues(new Uint8Array(16)), (byte) => byte.toString(16).padStart(2, '0')).join('');
                    window.localStorage.setItem(deviceKeyStorageKey, deviceKey);
                }

                return deviceKey;
            } catch (error) {
                return null;
            }
        };

        const base64UrlToUint8Array = (value) => {
            const padding = '='.repeat((4 - value.length % 4) % 4);
            const base64 = (value + padding).replace(/-/g, '+').replace(/_/g, '/');
            const raw = window.atob(base64);

            return Uint8Array.from([...raw].map((character) => character.charCodeAt(0)));
        };

        const updatePushIcon = async () => {
            const button = document.getElementById('new-chat-push-permission');
            if (!button) return;

            const icon = button.querySelector('i');
            let subscribed = false;

            if ('serviceWorker' in navigator && 'Notification' in window && Notification.permission === 'granted') {
                const registration = await navigator.serviceWorker.getRegistration('/');
                subscribed = Boolean(await registration?.pushManager.getSubscription());
            }

            icon.className = subscribed ? 'fas fa-bell text-success' : 'far fa-bell text-warning';
            button.title = subscribed
                ? 'Push notifications are active on this device'
                : 'Click to receive new chat alerts even when the panel is closed';
        };

        const saveSubscription = async (subscription) => {
            const json = subscription.toJSON();
            const response = await fetch(subscribeUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    endpoint: json.endpoint,
                    public_key: json.keys?.p256dh,
                    auth_token: json.keys?.auth,
                    content_encoding: window.PushManager?.supportedContentEncodings?.[0] || 'aes128gcm',
                    device_key: getDeviceKey(),
                }),
            });

            if (!response.ok) {
                throw new Error('The push subscription could not be saved.');
            }
        };

        const subscribeDevice = async (requestPermission = true) => {
            if (!vapidPublicKey || !('Notification' in window) || !('serviceWorker' in navigator) || !('PushManager' in window)) {
                throw new Error('Web Push is not available in this browser.');
            }

            let permission = Notification.permission;
            if (permission === 'default' && requestPermission) {
                permission = await Notification.requestPermission();
            }

            if (permission !== 'granted') {
                throw new Error('Notification permission was not granted.');
            }

            const registration = await navigator.serviceWorker.register('/service-worker.js', { scope: '/' });
            await navigator.serviceWorker.ready;

            let subscription = await registration.pushManager.getSubscription();
            let newSubscription = false;
            if (!subscription) {
                subscription = await registration.pushManager.subscribe({
                    userVisibleOnly: true,
                    applicationServerKey: base64UrlToUint8Array(vapidPublicKey),
                });
                newSubscription = true;
            }

            await saveSubscription(subscription);
            if (requestPermission || newSubscription) {
                await registration.showNotification('New chat push alerts enabled', {
                    body: 'This device can now receive alerts when the customer panel is closed.',
                    icon: '/favicon.ico',
                    badge: '/favicon.ico',
                    tag: 'new-chat-push-enabled',
                });
            }
            await updatePushIcon();
        };

        window.enableNewChatPushNotifications = async () => {
            try {
                await subscribeDevice(true);
            } catch (error) {
                window.alert(error.message || 'Push notifications could not be enabled.');
            }
        };

        if ('Notification' in window && pushEnabled && Notification.permission === 'granted') {
            subscribeDevice(false).catch(() => updatePushIcon());
        } else {
            updatePushIcon();
        }
    </script>
    @endscript
</li>
