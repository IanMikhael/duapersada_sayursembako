<script setup>
import LoadingModal from '@/Components/LoadingModal.vue';
import { ref, computed, onMounted } from 'vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import { Link, usePage } from '@inertiajs/vue3';

const mobileSidebarOpen = ref(false);
const collapsed = ref(false);

onMounted(() => {
    collapsed.value = localStorage.getItem('dp_sidebar_collapsed') === '1';
});

const toggleCollapse = () => {
    collapsed.value = !collapsed.value;
    localStorage.setItem('dp_sidebar_collapsed', collapsed.value ? '1' : '0');
};

const page = usePage();
const user = computed(() => page.props.auth.user);
const settings = computed(() => page.props.settings || {});
const roles = computed(() => user.value?.roles || []);
const isSuperAdmin = computed(() => Boolean(user.value?.is_super_admin) || user.value?.username === 'IT.DuaPersada' || roles.value.includes('Super Admin'));
const isPembeli = computed(() => !isSuperAdmin.value && roles.value.includes('Pembeli'));
const allowedPages = computed(() => user.value?.allowed_pages || []);

const canAccess = (pageKey) => {
    if (isSuperAdmin.value) return true;
    if (pageKey === 'users') return false;
    return allowedPages.value.includes(pageKey);
};

const menuSections = computed(() => {
    if (isPembeli.value) {
        return [
            {
                title: 'Portal Pelanggan',
                items: [
                    {
                        label: 'Ringkasan Belanja',
                        href: route('dashboard'),
                        active: route().current('dashboard'),
                        icon: 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6',
                    },
                    {
                        label: 'Nota Belanja Saya',
                        href: route('sales.index'),
                        active: route().current('sales.*'),
                        icon: 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
                    },
                ],
            },
        ];
    }

    const allSections = [
        {
            title: 'Utama',
            items: [
                {
                    key: 'dashboard',
                    label: 'Dashboard',
                    href: route('dashboard'),
                    active: route().current('dashboard'),
                    icon: 'M4 5a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1V5zm10 0a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1V5zM4 15a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1v-4zm10 0a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1v-4z',
                },
            ],
        },
        {
            title: 'Operasional Harian',
            items: [
                {
                    key: 'sales.create',
                    label: 'Catat Penjualan',
                    href: route('sales.create'),
                    active: route().current('sales.create'),
                    badge: 'Kasir',
                    icon: 'M12 4v16m8-8H4',
                },
                {
                    key: 'sales.index',
                    label: 'Daftar Transaksi',
                    href: route('sales.index'),
                    active: route().current('sales.index') || route().current('sales.edit'),
                    icon: 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01',
                },
                {
                    key: 'wastes',
                    label: 'Barang Rusak / Susut',
                    href: route('wastes.index'),
                    active: route().current('wastes.*'),
                    icon: 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z',
                },
                {
                    key: 'clients',
                    label: 'Data Client',
                    href: route('clients.index'),
                    active: route().current('clients.*'),
                    icon: 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z',
                },
            ],
        },
        {
            title: 'Data Master & Paket',
            items: [
                {
                    key: 'products',
                    label: 'Master Barang',
                    href: route('products.index'),
                    active: route().current('products.*'),
                    icon: 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4',
                },
                {
                    key: 'packages',
                    label: 'Paket Penjualan',
                    href: route('packages.index'),
                    active: route().current('packages.*'),
                    badge: 'Paket',
                    icon: 'M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10',
                },
            ],
        },
        {
            title: 'Laporan & Pengaturan',
            items: [
                {
                    key: 'reports',
                    label: 'Laporan Keuangan',
                    href: route('reports.index'),
                    active: route().current('reports.*'),
                    icon: 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z',
                },
                {
                    key: 'stock-movements',
                    label: 'Laporan Stok',
                    href: route('stock-movements.index'),
                    icon: 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4',
                    active: route().current('stock-movements.*'),
                },
                {
                    key: 'stock-adjustments',
                    label: 'Penyesuaian Stok',
                    href: route('stock-adjustments.index'),
                    icon: 'M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z',
                    active: route().current('stock-adjustments.*'),
                },
                {
                    key: 'audit-logs',
                    label: 'Audit Trail',
                    href: route('audit-logs.index'),
                    active: route().current('audit-logs.*'),
                    icon: 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z',
                },
                {
                    key: 'users',
                    label: 'Kelola User',
                    href: route('users.index'),
                    active: route().current('users.*'),
                    icon: 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z',
                },
                {
                    key: 'settings',
                    label: 'Pengaturan Usaha',
                    href: route('settings.index'),
                    active: route().current('settings.*'),
                    icon: 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z',
                },
            ],
        },
    ];

    return allSections
        .map((section) => ({
            ...section,
            items: section.items.filter((item) => canAccess(item.key)),
        }))
        .filter((section) => section.items.length > 0);
});
</script>

<template>
    <div class="min-h-screen bg-[#f3f6f4] text-slate-800">
        <!-- Backdrop Mobile -->
        <div
            v-if="mobileSidebarOpen"
            @click="mobileSidebarOpen = false"
            class="fixed inset-0 z-40 bg-slate-900/40 backdrop-blur-sm lg:hidden transition-opacity"
        ></div>

        <!-- Collapsible Left Sidebar -->
        <aside
            :class="[
                mobileSidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0',
                collapsed ? 'lg:w-[82px]' : 'lg:w-[264px]',
                'w-[264px]'
            ]"
            class="fixed inset-y-0 left-0 z-50 bg-white border-r border-slate-200/90 flex flex-col transition-all duration-200 ease-out shadow-lg lg:shadow-none"
        >
            <!-- Brand Header -->
            <div class="h-16 px-4 flex items-center justify-between border-b border-slate-100 shrink-0">
                <Link :href="route('dashboard')" class="flex items-center gap-3 min-w-0 group" :title="settings.business_name">
                    <div class="h-10 w-10 rounded-xl bg-emerald-600 flex items-center justify-center text-white font-extrabold text-sm shadow-sm overflow-hidden shrink-0 group-hover:bg-emerald-700 transition">
                        <img v-if="settings.business_logo_url" :src="settings.business_logo_url" alt="Logo" class="w-full h-full object-cover" />
                        <span v-else>{{ settings.business_name?.substring(0, 2)?.toUpperCase() || 'DP' }}</span>
                    </div>
                    <div v-if="!collapsed" class="min-w-0">
                        <span class="font-extrabold text-slate-900 tracking-tight text-[15px] block leading-tight truncate">
                            {{ settings.business_name || 'Dua Persada' }}
                        </span>
                        <span class="text-[11px] text-emerald-600 font-semibold tracking-wide block truncate">
                            {{ settings.business_tagline || 'Sayur & Sembako' }}
                        </span>
                    </div>
                </Link>

                <!-- Tombol Close Mobile -->
                <button
                    @click="mobileSidebarOpen = false"
                    class="lg:hidden p-1.5 rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-700"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Floating Collapse Button (Desktop) -->
            <button
                @click="toggleCollapse"
                :title="collapsed ? 'Perluas Sidebar' : 'Kecilkan Sidebar (Icon Saja)'"
                class="hidden lg:flex absolute -right-3 top-13 z-50 w-6 h-6 rounded-full bg-white border border-slate-200 shadow-sm items-center justify-center text-slate-500 hover:text-emerald-600 hover:border-emerald-300 transition"
            >
                <svg :class="collapsed ? 'rotate-180' : ''" class="w-3.5 h-3.5 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7" />
                </svg>
            </button>

            <!-- Menu Navigation -->
            <div class="flex-1 overflow-y-auto px-3 py-4 space-y-5">
                <div v-for="section in menuSections" :key="section.title" class="space-y-1">
                    <div v-if="!collapsed" class="px-3 pb-1 text-[10px] font-bold uppercase tracking-wider text-slate-400 truncate">
                        {{ section.title }}
                    </div>
                    <div v-else class="border-t border-slate-100 my-2"></div>

                    <Link
                        v-for="item in section.items"
                        :key="item.label"
                        :href="item.href"
                        prefetch
                        @click="mobileSidebarOpen = false"
                        :title="collapsed ? item.label : ''"
                        :class="[
                            item.active
                                ? 'bg-emerald-600 text-white font-semibold shadow-sm'
                                : 'text-slate-600 hover:bg-emerald-50/70 hover:text-emerald-800 font-medium',
                            collapsed ? 'justify-center px-2' : 'justify-between px-3'
                        ]"
                        class="group flex items-center py-2.5 rounded-xl text-[13.5px] transition-all duration-150"
                    >
                        <div class="flex items-center gap-3 min-w-0">
                            <span
                                :class="item.active
                                    ? 'bg-white/20 text-white'
                                    : 'bg-slate-100 text-slate-500 group-hover:bg-emerald-100/80 group-hover:text-emerald-700'"
                                class="w-8 h-8 rounded-lg flex items-center justify-center transition-colors shrink-0"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" :d="item.icon" />
                                </svg>
                            </span>
                            <span v-if="!collapsed" class="truncate">{{ item.label }}</span>
                        </div>

                        <span
                            v-if="item.badge && !collapsed"
                            :class="item.active ? 'bg-white/25 text-white' : 'bg-emerald-50 text-emerald-700 border border-emerald-200/80'"
                            class="px-2 py-0.5 rounded-full text-[10px] font-bold shrink-0"
                        >
                            {{ item.badge }}
                        </span>
                    </Link>
                </div>
            </div>

            <!-- User Profile Card di Bawah Sidebar -->
            <div class="p-3 border-t border-slate-100 bg-slate-50/70 shrink-0">
                <div
                    :class="collapsed ? 'justify-center p-2' : 'justify-between p-2.5'"
                    class="rounded-xl bg-white border border-slate-200/80 shadow-xs flex items-center gap-2"
                >
                    <Link :href="route('profile.edit')" class="flex items-center gap-2.5 min-w-0" :title="`${user?.name} (${roles[0]})`">
                        <div class="w-9 h-9 rounded-lg bg-emerald-600 text-white font-bold text-xs flex items-center justify-center overflow-hidden shrink-0">
                            <img v-if="user?.avatar_url" :src="user.avatar_url" alt="Avatar" class="w-full h-full object-cover" />
                            <span v-else>{{ user?.name?.charAt(0)?.toUpperCase() || 'U' }}</span>
                        </div>
                        <div v-if="!collapsed" class="min-w-0">
                            <div class="text-xs font-bold text-slate-800 truncate">{{ user?.name }}</div>
                            <div class="text-[11px] text-slate-500 truncate">@{{ user?.username }} • <span class="text-emerald-600 font-semibold">{{ roles[0] }}</span></div>
                        </div>
                    </Link>

                    <Link
                        v-if="!collapsed"
                        :href="route('logout')"
                        method="post"
                        as="button"
                        title="Keluar dari sistem"
                        class="p-1.5 rounded-lg text-slate-400 hover:text-red-600 hover:bg-red-50 transition shrink-0"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                        </svg>
                    </Link>
                </div>
            </div>
        </aside>

        <!-- Area Konten Utama -->
        <div :class="collapsed ? 'lg:pl-[82px]' : 'lg:pl-[264px]'" class="min-h-screen flex flex-col min-w-0 transition-all duration-200 ease-out">
            <!-- Top Bar Ringkas -->
            <header class="sticky top-0 z-20 h-16 bg-white/95 backdrop-blur-md border-b border-slate-200/80 px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <button
                        @click="mobileSidebarOpen = true"
                        class="lg:hidden p-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50"
                        aria-label="Buka menu"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>

                    <button
                        @click="toggleCollapse"
                        class="hidden lg:inline-flex p-2 rounded-xl border border-slate-200 text-slate-500 hover:bg-emerald-50 hover:text-emerald-700 hover:border-emerald-200 transition"
                        :title="collapsed ? 'Tampilkan Label Menu' : 'Mode Icon Saja'"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h10M4 18h16" />
                        </svg>
                    </button>

                    <div class="hidden sm:flex items-center gap-2 text-xs font-medium text-slate-500">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                        <span>{{ settings.business_name || 'Dua Persada' }}</span>
                    </div>
                </div>

                <div class="flex items-center gap-2.5">
                    <Link
                        v-if="!isPembeli && !route().current('sales.create')"
                        :href="route('sales.create')"
                        class="inline-flex items-center gap-1.5 px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-xl shadow-xs transition"
                    >
                        <span>+ Transaksi Baru</span>
                    </Link>

                    <Dropdown align="right" width="48">
                        <template #trigger>
                            <button type="button" class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
                                <span class="w-6 h-6 rounded-lg bg-emerald-600 text-white flex items-center justify-center overflow-hidden font-bold text-[11px]">
                                    <img v-if="user?.avatar_url" :src="user.avatar_url" alt="Avatar" class="w-full h-full object-cover" />
                                    <span v-else>{{ user?.name?.charAt(0)?.toUpperCase() || 'U' }}</span>
                                </span>
                                <span class="hidden sm:inline">{{ user?.name }}</span>
                                <svg class="h-4 w-4 text-slate-400" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </button>
                        </template>

                        <template #content>
                            <DropdownLink :href="route('profile.edit')">Profil & Foto Akun</DropdownLink>
                            <DropdownLink v-if="isAdmin" :href="route('settings.index')">Pengaturan Usaha</DropdownLink>
                            <DropdownLink :href="route('logout')" method="post" as="button">Keluar</DropdownLink>
                        </template>
                    </Dropdown>
                </div>
            </header>

            <!-- Page Header -->
            <div v-if="$slots.header" class="bg-white border-b border-slate-200/80 shadow-2xs">
                <div class="mx-auto max-w-7xl px-4 py-5 sm:px-6 lg:px-8">
                    <slot name="header" />
                </div>
            </div>

            <!-- Main Content -->
            <main class="flex-1">
                <slot />
            </main>
        </div>
            <LoadingModal />
    </div>
</template>
