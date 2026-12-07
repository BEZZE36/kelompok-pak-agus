<script setup>
import { computed } from 'vue';
import { RouterLink, useRoute } from 'vue-router';
import { ClipboardList, Ticket, Users, QrCode, Lock, ChevronRight } from '@/components/Icons';

const emit = defineEmits(['navigate']);
const route = useRoute();

const props = defineProps({
    admin: { type: Object, default: null },
    collapsed: { type: Boolean, default: false },
});

const admin = computed(() => props.admin);
const isSuperAdmin = computed(() => admin.value?.role === 'super_admin');
const hasPermission = (permission) => {
    if (isSuperAdmin.value) return true;
    return admin.value?.permissions?.includes(permission) || false;
};

const canAccessBookings = computed(() => hasPermission('access-bookings'));
const canAccessCoupons = computed(() => hasPermission('access-coupons'));
const canAccessUsers = computed(() => hasPermission('access-users'));
const canAccessTickets = computed(() => hasPermission('access-tickets'));

const canOpenBookings = computed(() => hasPermission('read-bookings') || hasPermission('write-bookings'));
const canOpenCoupons = computed(() => hasPermission('read-coupons') || hasPermission('write-coupons'));
const canOpenUsers = computed(() => hasPermission('read-users') || hasPermission('write-users'));
const canOpenTickets = computed(() => hasPermission('read-tickets') || hasPermission('write-tickets') || hasPermission('scan-tickets'));

const showManajemenSection = computed(() => {
    return canAccessBookings.value || canAccessCoupons.value || canAccessUsers.value || canAccessTickets.value;
});

const isActive = (path) => route.path.startsWith(path);
const handleNavigate = () => emit('navigate');

const items = computed(() => [
    { key: 'bookings', label: 'Pemesanan', icon: ClipboardList, href: '/admin/bookings', access: canAccessBookings.value, open: canOpenBookings.value },
    { key: 'coupons', label: 'Kupon', icon: Ticket, href: '/admin/coupons', access: canAccessCoupons.value, open: canOpenCoupons.value },
    { key: 'users', label: 'Pengguna', icon: Users, href: '/admin/users', access: canAccessUsers.value, open: canOpenUsers.value },
    { key: 'tickets', label: 'Scan Tiket', icon: QrCode, href: '/admin/tickets', access: canAccessTickets.value, open: canOpenTickets.value },
].filter((i) => i.access));
</script>

<template>
    <div>
        <div v-if="showManajemenSection && !collapsed" class="nav-section-label" aria-hidden="true">Manajemen</div>

        <template v-for="item in items" :key="item.key">
            <div v-if="!item.open" class="nav-item nav-locked" :title="collapsed ? item.label : undefined" aria-disabled="true">
                <span class="nav-icon"><component :is="item.icon" class="w-[18px] h-[18px]" /><Lock class="lock-chip" /></span>
                <span v-if="!collapsed" class="nav-label">{{ item.label }}</span>
                <Lock v-if="!collapsed" class="w-3 h-3 ml-auto opacity-60" />
            </div>
            <RouterLink
                v-else
                :to="item.href"
                class="nav-item"
                :class="{ 'nav-active': isActive(item.href), 'nav-collapsed': collapsed }"
                :title="collapsed ? item.label : undefined"
                @click="handleNavigate"
            >
                <span class="nav-icon"><component :is="item.icon" class="w-[18px] h-[18px]" /></span>
                <span v-if="!collapsed" class="nav-label">{{ item.label }}</span>
                <ChevronRight v-if="!collapsed" class="w-3.5 h-3.5 ml-auto opacity-0 group-hover:opacity-100 transition-opacity" aria-hidden="true" />
            </RouterLink>
        </template>
    </div>
</template>

<style scoped>
/* Same navigation family as SidebarNavKonten */
.nav-item {
    display: flex;
    align-items: center;
    gap: 0.65rem;
    width: 100%;
    padding: 0.6rem 0.65rem;
    margin-bottom: 0.15rem;
    border-radius: 0.6rem;
    color: #9db5aa;
    font-size: 0.82rem;
    font-weight: 500;
    cursor: pointer;
    transition: background-color 150ms cubic-bezier(0.2, 0, 0, 1), color 150ms cubic-bezier(0.2, 0, 0, 1);
    text-align: left;
    position: relative;
}

.nav-item:hover {
    background: rgba(141, 175, 157, 0.1);
    color: #e8f2ed;
}

.nav-item:focus-visible {
    outline: none;
    box-shadow: 0 0 0 2px rgba(44, 138, 99, 0.55);
}

.nav-active {
    background: rgba(21, 122, 87, 0.28);
    color: #ffffff;
    font-weight: 600;
}

.nav-active::before {
    content: '';
    position: absolute;
    left: 0;
    top: 20%;
    bottom: 20%;
    width: 3px;
    border-radius: 9999px;
    background: #2c8a63;
}

.nav-collapsed { justify-content: center; padding: 0.6rem 0; }
.nav-locked { cursor: not-allowed; opacity: 0.55; }

.nav-icon {
    position: relative;
    width: 1.6rem;
    height: 1.6rem;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    color: currentColor;
}

.lock-chip {
    position: absolute;
    bottom: -3px;
    right: -4px;
    width: 12px;
    height: 12px;
    padding: 1.5px;
    border-radius: 9999px;
    background: #123027;
    color: #9db5aa;
}

.nav-label {
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.nav-section-label {
    padding: 0.8rem 0.65rem 0.35rem;
    font-size: 0.62rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.14em;
    color: rgba(157, 181, 170, 0.65);
}
</style>
