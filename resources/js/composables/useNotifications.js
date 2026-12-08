import { router, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import { ref } from 'vue';

const notifications = ref([]);
const unreadCount = ref(0);
const latestId = ref(0);
const toasts = ref([]);
const isConnected = ref(false);
const wsStatus = ref('connecting'); // connecting | connected | fallback
const soundEnabled = ref(localStorage.getItem('yuma_notif_sound') !== '0');
const desktopPermission = ref(typeof Notification !== 'undefined' ? Notification.permission : 'denied');

let started = false;
let timerId = null;
let channel = null;
let consumerCount = 0;
let subscribedUserId = null;
let subscribedRole = null;

const playChime = () => {
    if (!soundEnabled.value || typeof window === 'undefined') return;
    try {
        const AudioCtx = window.AudioContext || window.webkitAudioContext;
        if (!AudioCtx) return;
        const ctx = new AudioCtx();
        const now = ctx.currentTime;

        const osc1 = ctx.createOscillator();
        const osc2 = ctx.createOscillator();
        const gain = ctx.createGain();

        osc1.type = 'sine';
        osc2.type = 'sine';
        osc1.frequency.setValueAtTime(587.33, now);
        osc2.frequency.setValueAtTime(880.0, now + 0.08);

        gain.gain.setValueAtTime(0.0001, now);
        gain.gain.exponentialRampToValueAtTime(0.08, now + 0.02);
        gain.gain.exponentialRampToValueAtTime(0.0001, now + 0.35);

        osc1.connect(gain);
        osc2.connect(gain);
        gain.connect(ctx.destination);

        osc1.start(now);
        osc1.stop(now + 0.14);
        osc2.start(now + 0.08);
        osc2.stop(now + 0.36);
    } catch {
        // ignore audio gesture restriction
    }
};

const showBrowserNotification = (item) => {
    if (typeof Notification === 'undefined' || Notification.permission !== 'granted') return;
    if (document.visibilityState === 'visible') return;
    try {
        const n = new Notification(item.title, {
            body: item.message,
            tag: `yuma-notif-${item.id}`,
        });
        n.onclick = () => {
            window.focus();
            if (item.url) router.visit(item.url);
            n.close();
        };
    } catch {
        // ignore
    }
};

const dismissToast = (id) => {
    toasts.value = toasts.value.filter((t) => t.id !== id);
};

const pushToast = (item) => {
    if (toasts.value.some((t) => t.id === item.id)) return;
    toasts.value = [item, ...toasts.value].slice(0, 4);
    setTimeout(() => dismissToast(item.id), 6500);
};

const handleIncomingNotification = (item) => {
    if (!item || !item.id) return;
    if (notifications.value.some((n) => n.id === item.id)) return;

    notifications.value = [item, ...notifications.value].slice(0, 20);
    unreadCount.value += 1;
    latestId.value = Math.max(latestId.value, Number(item.id));
    pushToast(item);
    showBrowserNotification(item);
    playChime();
};

const broadcastSync = () => {
    try {
        channel?.postMessage({ type: 'refresh' });
    } catch {
        // ignore
    }
};

const fetchFeed = async ({ silentNew = false } = {}) => {
    try {
        const res = await axios.get(route('notifications.feed'), {
            params: { since_id: latestId.value, limit: 15 },
        });
        const data = res.data || {};
        isConnected.value = true;
        unreadCount.value = Number(data.unread_count ?? 0);
        notifications.value = Array.isArray(data.notifications) ? data.notifications : [];

        const prevLatest = latestId.value;
        latestId.value = Number(data.latest_id ?? prevLatest);

        const newItems = Array.isArray(data.new_items) ? data.new_items : [];
        if (!silentNew && prevLatest > 0 && newItems.length > 0) {
            newItems.slice(0, 3).forEach((item) => {
                pushToast(item);
                showBrowserNotification(item);
            });
            playChime();
        }
    } catch {
        isConnected.value = false;
    }
};

const markRead = async (item) => {
    if (!item || item.is_read) return;
    item.is_read = true;
    unreadCount.value = Math.max(0, unreadCount.value - 1);
    notifications.value = notifications.value.map((n) => (n.id === item.id ? { ...n, is_read: true } : n));
    try {
        await axios.post(route('notifications.read', item.id));
        broadcastSync();
    } catch {
        // ignore
    }
};

const markAllRead = async () => {
    notifications.value = notifications.value.map((n) => ({ ...n, is_read: true }));
    unreadCount.value = 0;
    try {
        await axios.post(route('notifications.read-all'));
        broadcastSync();
    } catch {
        // ignore
    }
};

const openNotification = async (item) => {
    await markRead(item);
    dismissToast(item.id);
    if (item.url) {
        router.visit(item.url);
    }
};

const toggleSound = () => {
    soundEnabled.value = !soundEnabled.value;
    localStorage.setItem('yuma_notif_sound', soundEnabled.value ? '1' : '0');
    if (soundEnabled.value) playChime();
};

const requestDesktopPermission = async () => {
    if (typeof Notification === 'undefined') return 'denied';
    const perm = await Notification.requestPermission();
    desktopPermission.value = perm;
    return perm;
};

const sendTestNotification = async () => {
    const res = await axios.post(route('notifications.test'));
    if (wsStatus.value !== 'connected') {
        await fetchFeed({ silentNew: false });
        if (res.data?.notification) {
            handleIncomingNotification({ ...res.data.notification, is_read: false });
        }
    }
    broadcastSync();
};

const bindEchoChannels = () => {
    if (typeof window === 'undefined' || !window.Echo) {
        wsStatus.value = 'fallback';
        return;
    }

    const page = usePage();
    const user = page?.props?.auth?.user;
    if (!user?.id) return;

    if (subscribedUserId === user.id && subscribedRole === user.role) return;
    subscribedUserId = user.id;
    subscribedRole = user.role;

    const pusherConn = window.Echo.connector?.pusher?.connection;
    if (pusherConn) {
        const updateState = (state) => {
            if (state === 'connected') {
                wsStatus.value = 'connected';
                isConnected.value = true;
            } else if (state === 'connecting' || state === 'initialized') {
                wsStatus.value = 'connecting';
            } else {
                wsStatus.value = 'fallback';
            }
        };
        updateState(pusherConn.state);
        pusherConn.bind('state_change', ({ current }) => updateState(current));
    }

    const listenHandler = (payload) => {
        if (payload?.notification) {
            handleIncomingNotification(payload.notification);
        }
    };

    window.Echo.private('notifications.global').listen('.notification.created', listenHandler);
    if (user.role) {
        window.Echo.private(`notifications.role.${user.role}`).listen('.notification.created', listenHandler);
    }
    window.Echo.private(`notifications.user.${user.id}`).listen('.notification.created', listenHandler);
};

const unbindEchoChannels = () => {
    if (!window.Echo || !subscribedUserId) return;
    window.Echo.leave('notifications.global');
    if (subscribedRole) {
        window.Echo.leave(`notifications.role.${subscribedRole}`);
    }
    window.Echo.leave(`notifications.user.${subscribedUserId}`);
    subscribedUserId = null;
    subscribedRole = null;
};

const scheduleNext = () => {
    clearTimeout(timerId);
    if (consumerCount <= 0) return;
    const delay = wsStatus.value === 'connected' ? 30000 : 5000;
    timerId = setTimeout(async () => {
        if (document.visibilityState === 'visible') {
            await fetchFeed();
        }
        scheduleNext();
    }, delay);
};

const onVisibilityOrFocus = () => {
    if (document.visibilityState === 'visible') {
        fetchFeed();
    }
};

let removeInertiaListener = null;

const startRealtime = () => {
    consumerCount++;
    bindEchoChannels();
    if (started) return;
    started = true;

    if (typeof BroadcastChannel !== 'undefined') {
        channel = new BroadcastChannel('yumamotor_notifications');
        channel.onmessage = (e) => {
            if (e.data?.type === 'refresh') {
                fetchFeed({ silentNew: true });
            }
        };
    }

    document.addEventListener('visibilitychange', onVisibilityOrFocus);
    window.addEventListener('focus', onVisibilityOrFocus);
    removeInertiaListener = router.on('finish', () => {
        bindEchoChannels();
    });

    fetchFeed({ silentNew: true }).then(scheduleNext);
};

const stopRealtime = () => {
    consumerCount = Math.max(0, consumerCount - 1);
    if (consumerCount > 0 || !started) return;
    started = false;
    clearTimeout(timerId);
    document.removeEventListener('visibilitychange', onVisibilityOrFocus);
    window.removeEventListener('focus', onVisibilityOrFocus);
    if (removeInertiaListener) removeInertiaListener();
    unbindEchoChannels();
    channel?.close();
    channel = null;
};

export function useNotifications() {
    return {
        notifications,
        unreadCount,
        toasts,
        isConnected,
        wsStatus,
        soundEnabled,
        desktopPermission,
        fetchFeed,
        markRead,
        markAllRead,
        openNotification,
        dismissToast,
        toggleSound,
        requestDesktopPermission,
        sendTestNotification,
        startRealtime,
        stopRealtime,
    };
}
