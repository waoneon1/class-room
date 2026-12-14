<script>
(function () {
    // Notification bell dropdown
    const bellBtn = document.getElementById('notifBellBtn');
    const dropdown = document.getElementById('notifDropdown');
    const wrapper = document.getElementById('notifWrapper');

    if (bellBtn && dropdown && wrapper) {
        bellBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            const isHidden = dropdown.classList.contains('hidden');
            dropdown.classList.toggle('hidden');
            bellBtn.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
        });

        document.addEventListener('click', function (e) {
            if (!wrapper.contains(e.target)) {
                dropdown.classList.add('hidden');
                bellBtn.setAttribute('aria-expanded', 'false');
            }
        });
    }

    // Web Push setup
    const vapidPublicKey = @json(config('webpush.vapid.public_key'));
    const subscribeUrl = @json(route('siswa.push-subscriptions.store'));
    const unsubscribeUrl = @json(route('siswa.push-subscriptions.destroy'));
    const csrfToken = @json(csrf_token());

    const banner = document.getElementById('pushPermissionBanner');
    const bannerEnableBtn = document.getElementById('pushEnableBannerBtn');
    const bannerDismissBtn = document.getElementById('pushDismissBtn');
    const statusText = document.getElementById('pushStatusText');
    const toggleBtn = document.getElementById('pushToggleBtn');

    function urlBase64ToUint8Array(base64String) {
        const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
        const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
        const rawData = window.atob(base64);
        const outputArray = new Uint8Array(rawData.length);
        for (let i = 0; i < rawData.length; ++i) {
            outputArray[i] = rawData.charCodeAt(i);
        }
        return outputArray;
    }

    function setToggleUI(state, message) {
        if (statusText) {
            statusText.textContent = message;
        }
        if (!toggleBtn) {
            return;
        }

        toggleBtn.classList.remove(
            'hidden',
            'bg-primary', 'hover:bg-primary-dark', 'text-white',
            'bg-red-50', 'hover:bg-red-100', 'text-red-600'
        );

        if (state === 'subscribed') {
            toggleBtn.textContent = 'Nonaktifkan';
            toggleBtn.classList.add('bg-red-50', 'hover:bg-red-100', 'text-red-600');
            toggleBtn.dataset.action = 'unsubscribe';
        } else if (state === 'unsubscribed') {
            toggleBtn.textContent = 'Aktifkan';
            toggleBtn.classList.add('bg-primary', 'hover:bg-primary-dark', 'text-white');
            toggleBtn.dataset.action = 'subscribe';
        } else {
            toggleBtn.classList.add('hidden');
        }
    }

    async function syncSubscriptionToServer(subscription) {
        const json = subscription.toJSON();
        const encodings = (PushManager.supportedContentEncodings || ['aes128gcm']);

        await fetch(subscribeUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify({
                endpoint: json.endpoint,
                keys: json.keys || {},
                contentEncoding: encodings[0] || 'aes128gcm',
            }),
        });
    }

    async function getRegistration() {
        return navigator.serviceWorker.register('/sw.js');
    }

    async function subscribeUser() {
        if (!vapidPublicKey) {
            setToggleUI('unsupported', 'VAPID key belum dikonfigurasi');
            return;
        }

        const permission = await Notification.requestPermission();
        if (permission !== 'granted') {
            if (permission === 'denied') {
                setToggleUI('denied', 'Diblokir — ubah di pengaturan browser');
            } else {
                setToggleUI('unsubscribed', 'Belum diaktifkan');
            }
            if (banner) {
                banner.classList.add('hidden');
            }
            return;
        }

        const registration = await getRegistration();
        await navigator.serviceWorker.ready;

        let subscription = await registration.pushManager.getSubscription();
        if (!subscription) {
            subscription = await registration.pushManager.subscribe({
                userVisibleOnly: true,
                applicationServerKey: urlBase64ToUint8Array(vapidPublicKey),
            });
        }

        await syncSubscriptionToServer(subscription);
        setToggleUI('subscribed', 'Aktif di perangkat ini');
        if (banner) {
            banner.classList.add('hidden');
        }
    }

    async function unsubscribeUser() {
        const registration = await getRegistration();
        const subscription = await registration.pushManager.getSubscription();

        if (subscription) {
            const endpoint = subscription.endpoint;
            await subscription.unsubscribe();
            await fetch(unsubscribeUrl, {
                method: 'DELETE',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({ endpoint }),
            });
        }

        setToggleUI('unsubscribed', 'Nonaktif di perangkat ini');
    }

    async function initPushState() {
        if (!('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) {
            setToggleUI('unsupported', 'Browser tidak mendukung Web Push');
            return;
        }

        if (!window.isSecureContext && location.hostname !== 'localhost' && location.hostname !== '127.0.0.1') {
            setToggleUI('unsupported', 'Membutuhkan koneksi HTTPS');
            return;
        }

        if (!vapidPublicKey) {
            setToggleUI('unsupported', 'VAPID key belum dikonfigurasi');
            return;
        }

        if (Notification.permission === 'denied') {
            setToggleUI('denied', 'Diblokir — ubah di pengaturan browser');
            return;
        }

        try {
            const registration = await getRegistration();
            const subscription = await registration.pushManager.getSubscription();

            if (subscription) {
                await syncSubscriptionToServer(subscription);
                setToggleUI('subscribed', 'Aktif di perangkat ini');
                return;
            }

            if (Notification.permission === 'granted') {
                // Izin sudah diberikan sebelumnya, buat/sync subscription baru
                await subscribeUser();
                return;
            }

            setToggleUI('unsubscribed', 'Belum diaktifkan');
            if (banner && localStorage.getItem('push_banner_dismissed') !== '1') {
                banner.classList.remove('hidden');
            }
        } catch (err) {
            setToggleUI('unsupported', 'Gagal memuat Service Worker');
        }
    }

    if (bannerEnableBtn) {
        bannerEnableBtn.addEventListener('click', () => subscribeUser().catch(() => {}));
    }

    if (bannerDismissBtn && banner) {
        bannerDismissBtn.addEventListener('click', function () {
            localStorage.setItem('push_banner_dismissed', '1');
            banner.classList.add('hidden');
        });
    }

    if (toggleBtn) {
        toggleBtn.addEventListener('click', function () {
            if (toggleBtn.dataset.action === 'unsubscribe') {
                unsubscribeUser().catch(() => {});
            } else {
                subscribeUser().catch(() => {});
            }
        });
    }

    initPushState();
})();
</script>
