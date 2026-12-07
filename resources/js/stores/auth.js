import { defineStore } from 'pinia';

let inFlightUserPromise = null;

export const useAuthStore = defineStore('auth', {
    state: () => ({
        user: null,
        isAuthenticated: false,
        loading: false,
        initialized: false,
    }),

    getters: {
        displayName: (state) => state.user?.name || 'Pengguna',
        avatarUrl: (state) => {
            if (!state.user) return null;
            if (state.user.avatar_url) return state.user.avatar_url;
            return `https://ui-avatars.com/api/?name=${encodeURIComponent(state.user.name || 'U')}&background=059669&color=fff`;
        },
        email: (state) => state.user?.email || '',
        userId: (state) => state.user?.id || null,
        isAdmin: (state) => !!state.user?.is_admin || !!state.user?.role,
        role: (state) => state.user?.role || 'user',
        permissions: (state) => state.user?.permissions || [],

        /**
         * Generic Permission Checker
         * @param {String} permissionName Example: 'manage-flora'
         */
        hasPermission: (state) => (permissionName) => {
            // Super Admin bypass everything
            if (state.user?.role === 'super_admin') return true;

            // Allow if array includes the specific permission slug
            if (state.user?.permissions && Array.isArray(state.user.permissions)) {
                return state.user.permissions.includes(permissionName);
            }
            return false;
        },
    },

    actions: {
        /**
         * Fetch auth user from API and initialize state.
         * Single in-flight promise prevents duplicate requests.
         */
        async fetchUser(force = false) {
            if (this.initialized && !force && this.user) return this.user;
            if (inFlightUserPromise && !force) return inFlightUserPromise;

            this.loading = true;

            const isAdminPath = window.location.pathname.startsWith('/admin');
            const apiEndpoint = isAdminPath ? '/admin/api/me' : '/api/auth/user';

            inFlightUserPromise = (async () => {
                try {
                    const response = await fetch(apiEndpoint, {
                        method: 'GET',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'Cache-Control': 'no-cache',
                            'Pragma': 'no-cache',
                        },
                        credentials: 'include',
                        cache: 'no-store',
                    });
                    if (response.ok) {
                        const data = await response.json();
                        if (data && data.id) {
                            this.user = data;
                            this.isAuthenticated = true;
                        } else {
                            this.user = null;
                            this.isAuthenticated = false;
                        }
                    } else {
                        this.user = null;
                        this.isAuthenticated = false;
                    }
                } catch {
                    this.user = null;
                    this.isAuthenticated = false;
                } finally {
                    this.loading = false;
                    this.initialized = true;
                    inFlightUserPromise = null;
                }
                return this.user;
            })();

            return inFlightUserPromise;
        },

        /**
         * Check session validity for real-time updates and auto-logout.
         */
        async checkSession() {
            if (!this.user) return;

            const isAdminPath = window.location.pathname.startsWith('/admin');
            const apiEndpoint = isAdminPath ? '/admin/api/session-check' : '/api/auth/session-check';

            try {
                const response = await fetch(apiEndpoint, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                });
                const data = await response.json();
                if (!response.ok || !data.valid) {
                    if (data.reason === 'password_changed') {
                        alert(data.message || 'Password Anda telah diubah. Silakan login kembali.');
                    }
                    this.clearUser();
                    window.location.href = data.redirect || '/login';
                    return;
                }
                if (data.user) {
                    this.user = data.user;
                } else if (data.admin) { // Untuk payload response Session API Admin
                    this.user = data.admin;
                }
            } catch {
                // Silently fail on network errors
            }
        },

        /**
         * Set user directly (e.g. after login).
         */
        setUser(user) {
            this.user = user;
            this.isAuthenticated = !!user;
            this.initialized = true;
        },

        /**
         * Clear auth state (logout).
         */
        clearUser() {
            this.user = null;
            this.isAuthenticated = false;
        },

        /**
         * Logout via API.
         */
        async logout() {
            try {
                const isAdminPath = window.location.pathname.startsWith('/admin');
                const logoutEndpoint = isAdminPath ? '/admin/logout' : '/logout';

                const token = document.querySelector('meta[name="csrf-token"]')?.content || '';
                await fetch(logoutEndpoint, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token,
                    },
                    credentials: 'same-origin',
                });
            } catch {
                // Silent fail — we're logging out anyway
            }
            this.clearUser();
            window.location.href = '/';
        },
    },
});
