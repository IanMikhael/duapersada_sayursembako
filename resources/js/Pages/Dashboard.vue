<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    role: String,
    canViewProfit: Boolean,
    todayStats: Object,
    chart7Days: Array,
    topProducts: Array,
    clientStats: Object,
});

const page = usePage();
const user = computed(() => page.props.auth.user);

const formatRupiah = (val) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(val || 0);
};

const maxChartOmzet = computed(() => {
    if (!props.chart7Days?.length) return 1;
    const max = Math.max(...props.chart7Days.map(d => d.omzet));
    return max > 0 ? max : 1;
});
</script>

<template>
    <Head title="Dashboard" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 class="text-xl font-bold text-slate-800">Halo, {{ user.name }}!</h2>
                    <p class="text-xs text-slate-500">Ringkasan aktivitas harian Dua Persada Sayur & Sembako.</p>
                </div>
                <div class="flex items-center gap-2">
                    <Link v-if="role !== 'Pembeli'" :href="route('sales.create')" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-xl shadow-xs">
                        + Catat Penjualan
                    </Link>
                    <span class="px-3 py-1.5 rounded-xl bg-slate-100 text-slate-700 text-xs font-semibold">
                        {{ role }}
                    </span>
                </div>
            </div>
        </template>

        <div class="py-6">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 space-y-6">
                <template v-if="role === 'Pembeli' && clientStats">
                    <div class="bg-linear-to-r from-emerald-600 to-teal-600 rounded-2xl p-6 text-white shadow-md">
                        <h3 class="text-lg sm:text-xl font-bold">Portal Belanja Pelanggan Dua Persada</h3>
                        <p class="text-sm text-emerald-50 mt-1">
                            Pantau seluruh riwayat belanja sayur & sembako Anda secara real-time, lengkap dengan rincian harga dan jumlah tiap nota.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
                            <div class="text-xs text-slate-500">Belanja Bulan Ini</div>
                            <div class="text-2xl font-extrabold text-slate-900 mt-1">{{ formatRupiah(clientStats.month_spend) }}</div>
                        </div>
                        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
                            <div class="text-xs text-slate-500">Total Akumulasi Belanja</div>
                            <div class="text-2xl font-extrabold text-emerald-600 mt-1">{{ formatRupiah(clientStats.total_spend) }}</div>
                        </div>
                        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
                            <div class="text-xs text-slate-500">Jumlah Nota Transaksi</div>
                            <div class="text-2xl font-extrabold text-slate-900 mt-1">{{ clientStats.tx_count }} Nota</div>
                        </div>
                    </div>

                    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                            <h4 class="font-bold text-slate-800 text-sm">5 Nota Belanja Terakhir Anda</h4>
                            <Link :href="route('sales.index')" class="text-xs font-semibold text-emerald-600 hover:text-emerald-800">
                                Lihat Semua Nota →
                            </Link>
                        </div>
                        <div class="divide-y divide-slate-100">
                            <div v-if="clientStats.recent_sales.length === 0" class="p-8 text-center text-sm text-slate-400">
                                Belum ada catatan belanja atas nama Anda.
                            </div>
                            <div v-for="s in clientStats.recent_sales" :key="s.id" class="p-4 flex items-center justify-between text-sm">
                                <div>
                                    <div class="font-mono text-xs font-semibold text-emerald-700">{{ s.invoice_no }}</div>
                                    <div class="text-xs text-slate-500">{{ new Date(s.sold_at).toLocaleString('id-ID') }} • {{ s.items.length }} macam barang</div>
                                </div>
                                <div class="font-bold text-slate-900">{{ formatRupiah(s.total) }}</div>
                            </div>
                        </div>
                    </div>
                </template>

                <template v-else-if="todayStats">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
                            <div class="text-xs text-slate-500">Omzet Penjualan Hari Ini</div>
                            <div class="text-2xl font-extrabold text-slate-900 mt-1">{{ formatRupiah(todayStats.omzet) }}</div>
                        </div>

                        <div v-if="canViewProfit" class="bg-emerald-600 p-5 rounded-2xl text-white shadow-sm">
                            <div class="text-xs text-emerald-100">Untung Bersih Hari Ini</div>
                            <div class="text-2xl font-extrabold mt-1">{{ formatRupiah(todayStats.net_profit) }}</div>
                            <div class="text-[11px] text-emerald-100 mt-1">Sudah dikurangi nilai barang rusak hari ini</div>
                        </div>

                        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
                            <div class="text-xs text-slate-500">Jumlah Transaksi Hari Ini</div>
                            <div class="text-2xl font-extrabold text-slate-900 mt-1">{{ todayStats.tx_count }} Transaksi</div>
                        </div>
                    </div>

                    <div v-if="canViewProfit" class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                        <div class="lg:col-span-7 bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs space-y-4">
                            <div>
                                <h3 class="font-bold text-slate-800 text-sm">Grafik Omzet 7 Hari Terakhir</h3>
                                <p class="text-xs text-slate-400">Perbandingan penjualan harian dalam seminggu terakhir</p>
                            </div>
                            <div class="grid grid-cols-7 gap-2 items-end h-44 pt-4">
                                <div v-for="d in chart7Days" :key="d.label" class="flex flex-col items-center gap-1.5 h-full justify-end">
                                    <div class="text-[10px] font-semibold text-slate-600 truncate max-w-full">
                                        {{ d.omzet > 0 ? (d.omzet / 1000).toFixed(0) + 'k' : '0' }}
                                    </div>
                                    <div
                                        class="w-full max-w-9 bg-emerald-500 rounded-t-lg transition-all"
                                        :style="{ height: Math.max((d.omzet / maxChartOmzet) * 110, 6) + 'px' }"
                                    ></div>
                                    <div class="text-[11px] font-medium text-slate-500">{{ d.label }}</div>
                                </div>
                            </div>
                        </div>

                        <div class="lg:col-span-5 bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs space-y-4">
                            <div>
                                <h3 class="font-bold text-slate-800 text-sm">5 Barang Terlaris (30 Hari)</h3>
                                <p class="text-xs text-slate-400">Berdasarkan nilai omzet penjualan tertinggi</p>
                            </div>
                            <div class="divide-y divide-slate-100">
                                <div v-if="!topProducts?.length" class="py-8 text-center text-xs text-slate-400">Belum ada data penjualan.</div>
                                <div v-for="(p, idx) in topProducts" :key="idx" class="py-2.5 flex items-center justify-between text-sm">
                                    <div>
                                        <span class="font-semibold text-slate-800">{{ idx + 1 }}. {{ p.name }}</span>
                                        <div class="text-xs text-slate-400">Terjual: {{ p.total_qty }} {{ p.unit }}</div>
                                    </div>
                                    <span class="font-bold text-emerald-700">{{ formatRupiah(p.total_omzet) }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <Link :href="route('sales.create')" class="bg-white p-5 rounded-2xl border border-slate-200/80 hover:border-emerald-400 shadow-xs transition space-y-1">
                            <div class="text-emerald-600 font-bold text-sm">1. Input Penjualan →</div>
                            <p class="text-xs text-slate-500">Catat belanja client lama atau tambah client baru langsung di kasir.</p>
                        </Link>
                        <Link :href="route('wastes.index')" class="bg-white p-5 rounded-2xl border border-slate-200/80 hover:border-amber-400 shadow-xs transition space-y-1">
                            <div class="text-amber-600 font-bold text-sm">2. Catat Barang Rusak →</div>
                            <p class="text-xs text-slate-500">Input sayur layu atau barang rusak agar untung bersih tetap akurat.</p>
                        </Link>
                        <Link v-if="canViewProfit" :href="route('reports.index')" class="bg-white p-5 rounded-2xl border border-slate-200/80 hover:border-sky-400 shadow-xs transition space-y-1">
                            <div class="text-sky-600 font-bold text-sm">3. Buka Laporan & Export →</div>
                            <p class="text-xs text-slate-500">Cek untung bersih harian/bulanan dan unduh file PDF atau Excel.</p>
                        </Link>
                    </div>
                </template>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
