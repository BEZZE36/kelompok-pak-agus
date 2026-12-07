<script>
/**
 * BlockDetector.vue
 * Validates blocked status on navigation and window focus for logged-in users.
 */
import { onMounted, onUnmounted, ref, watch } from 'vue';

export default {
    props: {
        user: { type: Object, default: null }
    },
    setup(props) {
        let checkInterval = null;
        const CHECK_INTERVAL_MS = 180000; // 3 minutes fallback interval

        const checkUserStatus = async () => {
            if (!props.user || props.user.is_admin) return;
            if (window.location.pathname.startsWith('/admin')) return;
            if (window.location.pathname === '/account-blocked') return;
            
            try {
                const response = await fetch('/api/user/check-status', {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                });
                
                if (response.ok) {
                    const data = await response.json();
                    if (data.is_blocked) {
                        window.location.href = '/account-blocked';
                    }
                }
            } catch (e) {
                // Silently fail
            }
        };

        const handleVisibility = () => {
            if (document.visibilityState === 'visible' && props.user) {
                checkUserStatus();
            }
        };

        const setupWatcher = () => {
            if (props.user && !props.user.is_admin) {
                if (!checkInterval) {
                    checkInterval = setInterval(checkUserStatus, CHECK_INTERVAL_MS);
                }
            } else if (checkInterval) {
                clearInterval(checkInterval);
                checkInterval = null;
            }
        };

        watch(() => props.user, setupWatcher);

        onMounted(() => {
            setupWatcher();
            document.addEventListener('visibilitychange', handleVisibility);
        });

        onUnmounted(() => {
            if (checkInterval) clearInterval(checkInterval);
            document.removeEventListener('visibilitychange', handleVisibility);
        });

        return {};
    }
};
</script>

<template>
    <!-- This component has no visual output -->
</template>
