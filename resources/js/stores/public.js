import { defineStore } from 'pinia';
import { fetchJson } from '@/utils/fetchJson';
import { useAuthStore } from '@/stores/auth';

let bootstrapPromise = null;

export const usePublicStore = defineStore('public', {
    state: () => ({
        initialized: false,
        loading: false,
        siteInfo: {},
        announcements: [],
        newsletterSubscription: null,
    }),

    actions: {
        async bootstrap(force = false) {
            if (this.initialized && !force) return this.$state;
            if (bootstrapPromise && !force) return bootstrapPromise;

            this.loading = true;
            bootstrapPromise = fetchJson('/api/public/bootstrap', {
                cache: 'no-store',
                headers: { 'Cache-Control': 'no-cache' },
            }).then((data) => {
                this.siteInfo = data.site_info || {};
                this.announcements = data.announcements || [];
                this.newsletterSubscription = data.newsletter_subscription || null;
                useAuthStore().setUser(data.user || null);
                this.initialized = true;
                return data;
            }).finally(() => {
                this.loading = false;
                bootstrapPromise = null;
            });

            return bootstrapPromise;
        },
    },
});
