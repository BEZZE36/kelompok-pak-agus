<script setup>
import { computed } from 'vue';
import { RouterLink, useRoute } from 'vue-router';
import { UserCircle, Shield, Database, Lock, ChevronRight, Bot, Settings } from '@/components/Icons';

const emit = defineEmits(['navigate']);
const route = useRoute();

const props = defineProps({
    admin: { type: Object, default: null },
    collapsed: { type: Boolean, default: false },
});

const adminUser = computed(() => props.admin);
const isSuperAdmin = computed(() => adminUser.value?.role === 'super_admin');
const hasPermission = (permission) => {
    if (isSuperAdmin.value) return true;
    return adminUser.value?.permissions?.includes(permission) || false;
};

const canAccessAdmins = computed(() => hasPermission('access-admins'));
const canAccessRoles = computed(() => hasPermission('access-roles'));
const canAccessDatabase = computed(() => hasPermission('access-database'));

const canOpenAdmins = computed(() => hasPermission('read-admins') || hasPermission('write-admins'));
const canOpenRoles = computed(() => hasPermission('read-roles') || hasPermission('write-roles'));
const canOpenDatabase = computed(() => hasPermission('read-database') || hasPermission('write-database'));

const isActive = (path) => route.path.startsWith(path);
const handleNavigate = () => emit('navigate');

const items = computed(() => [
    { key: 'general', label: 'Pengaturan & AI', icon: Bot, href: '/admin/site-info/general', access: true, open: true },
    { key: 'admins', label: 'Kelola Admin', icon: UserCircle, href: '/admin/admins', access: canAccessAdmins.value, open: canOpenAdmins.value },
    { key: 'roles', label: 'Role & Akses', icon: Shield, href: '/admin/roles', access: canAccessRoles.value, open: canOpenRoles.value },
    { key: 'database', label: 'Database', icon: Database, href: '/admin/database', access: canAccessDatabase.value, open: canOpenDatabase.value },
].filter((i) => i.access));
</script>

<template>
    <div>
        <div v-if="!collapsed" class="nav-section-label" aria-hidden="true">Pengaturan</div>
        <div v-else class="nav-section-spacer" aria-hidden="true"></div>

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

.nav-section-spacer {
    padding-top: 0.8rem;
}
</style>
