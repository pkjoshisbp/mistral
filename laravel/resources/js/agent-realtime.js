import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.Pusher = Pusher;
const element = document.querySelector('[data-conversation-realtime-org]');
const orgId = element?.getAttribute('data-conversation-realtime-org');
const appKey = import.meta.env.VITE_REVERB_APP_KEY;
const isAdminInbox = element?.hasAttribute('data-admin-inbox');
if (element && appKey && (orgId || isAdminInbox)) {
    const echo = new Echo({
        broadcaster: 'reverb',
        key: appKey,
        wsHost: window.location.hostname,
        wsPort: 80,
        wssPort: 443,
        forceTLS: window.location.protocol === 'https:',
        enabledTransports: ['ws', 'wss'],
        channelAuthorization: {
            endpoint: '/broadcasting/auth',
            transport: 'ajax',
        },
    });
    echo.private(orgId ? ('organizations.' + orgId + '.conversations') : 'admin.all-conversations')
        .listen('.conversation.ownership.changed', () => {
            if (window.Livewire) window.Livewire.dispatch('conversation-ownership-updated');
        });
    window.addEventListener('beforeunload', () => echo.disconnect(), {once: true});
}

// Analytics dashboards: push updates on saved events, no polling.
const analyticsElement = document.querySelector('[data-analytics-realtime]');
if (analyticsElement && appKey) {
    const analyticsEcho = new Echo({
        broadcaster: 'reverb',
        key: appKey,
        wsHost: window.location.hostname,
        wsPort: 80,
        wssPort: 443,
        forceTLS: window.location.protocol === 'https:',
        enabledTransports: ['ws', 'wss'],
        channelAuthorization: { endpoint: '/broadcasting/auth', transport: 'ajax' },
    });
    const adminAnalytics = analyticsElement.dataset.analyticsRealtime === 'admin';
    const channel = adminAnalytics ? 'admin.analytics' :
        'organizations.' + analyticsElement.dataset.analyticsOrg + '.analytics';
    if (adminAnalytics || analyticsElement.dataset.analyticsOrg) {
        analyticsEcho.private(channel).listen('.analytics.changed', (event) => {
            if (window.Livewire) window.Livewire.dispatch('analytics-updated', { organizationId: event.organization_id });
        });
    }
    window.addEventListener('beforeunload', () => analyticsEcho.disconnect(), { once: true });
}
