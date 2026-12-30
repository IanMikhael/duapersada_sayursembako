<script setup>
import { router } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    paginator: {
        type: Object,
        required: true,
    },
    perPageOptions: {
        type: Array,
        default: () => [
            { value: '10', label: '10' },
            { value: '25', label: '25' },
            { value: '50', label: '50' },
            { value: '100', label: '100' },
            { value: 'all', label: 'All' },
        ],
    },
});

const currentPerPage = computed(() => {
    const params = new URLSearchParams(window.location.search);
    const fromUrl = params.get('per_page');
    if (fromUrl) return fromUrl;
    if (props.paginator?.per_page >= 10000) return 'all';
    return String(props.paginator?.per_page || '10');
});

const changePerPage = (event) => {
    const value = event.target.value;
    const url = new URL(window.location.href);
    url.searchParams.set('per_page', value);
    url.searchParams.set('page', '1');
    router.get(url.pathname + url.search, {}, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
};

const goTo = (url) => {
    if (!url) return;
    router.get(url, {}, {
        preserveState: true,
        preserveScroll: true,
    });
};

const pageLinks = computed(() => {
    const links = props.paginator?.links || [];
    if (links.length <= 2) return [];
    return links.slice(1, -1);
});

const prevUrl = computed(() => props.paginator?.prev_page_url || null);
const nextUrl = computed(() => props.paginator?.next_page_url || null);
</script>

<template>
    <div
        v-if="paginator && paginator.total >= 0"
        class="bg-white border border-slate-200/80 rounded-2xl px-4 py-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 shadow-xs"
    >
        <!-- Kiri: Dropdown per halaman + Info jumlah data -->
        <div class="flex flex-wrap items-center gap-3">
            <select
                :value="currentPerPage"
                @change="changePerPage"
                class="rounded-xl border-slate-300 text-xs font-semibold text-slate-700 bg-slate-50 hover:bg-white py-1.5 pl-3 pr-7 focus:border-emerald-500 focus:ring-emerald-500 cursor-pointer"
                title="Jumlah data per halaman"
            >
                <option v-for="opt in perPageOptions" :key="opt.value" :value="opt.value">
                    {{ opt.label }}
                </option>
            </select>

            <p class="text-xs sm:text-sm text-slate-600">
                <template v-if="paginator.total > 0">
                    Menampilkan data ke
                    <span class="font-semibold text-slate-800">{{ paginator.from ?? 0 }}</span>
                    hingga
                    <span class="font-semibold text-slate-800">{{ paginator.to ?? 0 }}</span>
                    dari
                    <span class="font-semibold text-slate-800">{{ paginator.total }}</span>
                    data
                </template>
                <template v-else>
                    Tidak ada data yang ditampilkan
                </template>
            </p>
        </div>

        <!-- Kanan: Tombol navigasi < 1 2 > -->
        <div v-if="paginator.total > 0" class="flex items-center justify-end gap-1">
            <button
                type="button"
                :disabled="!prevUrl"
                @click="goTo(prevUrl)"
                class="w-8 h-8 inline-flex items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 disabled:opacity-35 disabled:hover:bg-transparent transition"
                aria-label="Sebelumnya"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                </svg>
            </button>

            <template v-for="(link, idx) in pageLinks" :key="idx">
                <span
                    v-if="link.label === '...'"
                    class="w-8 h-8 inline-flex items-center justify-center text-xs text-slate-400"
                >
                    ...
                </span>
                <button
                    v-else
                    type="button"
                    @click="goTo(link.url)"
                    :disabled="!link.url || link.active"
                    :class="link.active
                        ? 'bg-emerald-600 text-white font-bold shadow-xs'
                        : 'text-slate-600 hover:bg-slate-100 font-medium'"
                    class="min-w-8 h-8 px-2 inline-flex items-center justify-center rounded-lg text-xs transition"
                    v-html="link.label"
                />
            </template>

            <button
                type="button"
                :disabled="!nextUrl"
                @click="goTo(nextUrl)"
                class="w-8 h-8 inline-flex items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 disabled:opacity-35 disabled:hover:bg-transparent transition"
                aria-label="Berikutnya"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                </svg>
            </button>
        </div>
    </div>
</template>
