<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { ref, watch, computed, nextTick } from 'vue';
import { toPng } from 'html-to-image';

const props = defineProps({
    sales: Object,
    filters: Object,
    canViewProfit: Boolean,
    isPembeli: Boolean,
});

const page = usePage();
const settings = computed(() => page.props.settings || {});

const search = ref(props.filters.search || '');
const date = ref(props.filters.date || '');
const expandedId = ref(null);

const receiptModalSale = ref(null);
const receiptRef = ref(null);
const previewImageUrl = ref(null);
const generatingImage = ref(false);

watch([search, date], ([s, d]) => {
    router.get(route('sales.index'), { search: s, date: d }, { preserveState: true, replace: true });
});

const formatRupiah = (val) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(val || 0);
};

const formatDate = (iso) => {
    return new Date(iso).toLocaleString('id-ID', {
        day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit'
    });
};

const deleteSale = (sale) => {
    if (confirm(`Yakin ingin menghapus nota ${sale.invoice_no}?`)) {
        router.delete(route('sales.destroy', sale.id));
    }
};

const buildPngDataUrl = async () => {
    await nextTick();
    // Beri jeda singkat agar gambar logo selesai dimuat di DOM tersembunyi
    await new Promise(resolve => setTimeout(resolve, 120));
    if (!receiptRef.value) return null;

    return await toPng(receiptRef.value, {
        cacheBust: true,
        pixelRatio: 2.5,
        width: 680,
        backgroundColor: '#ffffff',
        skipFonts: true,
        fontEmbedCSS: '',
    });
};

const openReceiptPreview = async (sale) => {
    receiptModalSale.value = sale;
    previewImageUrl.value = null;
    generatingImage.value = true;
    try {
        previewImageUrl.value = await buildPngDataUrl();
    } catch (err) {
        console.error(err);
    } finally {
        generatingImage.value = false;
    }
};

const triggerDownloadPng = (dataUrl, invoiceNo) => {
    const link = document.createElement('a');
    link.download = `Nota-${invoiceNo}.png`;
    link.href = dataUrl;
    link.click();
};

const downloadFromModal = async () => {
    if (!receiptModalSale.value) return;
    if (previewImageUrl.value) {
        triggerDownloadPng(previewImageUrl.value, receiptModalSale.value.invoice_no);
        return;
    }
    generatingImage.value = true;
    try {
        const url = await buildPngDataUrl();
        if (url) {
            previewImageUrl.value = url;
            triggerDownloadPng(url, receiptModalSale.value.invoice_no);
        }
    } finally {
        generatingImage.value = false;
    }
};

const quickDownloadPng = async (sale) => {
    receiptModalSale.value = sale;
    previewImageUrl.value = null;
    generatingImage.value = true;
    try {
        const url = await buildPngDataUrl();
        if (url) {
            previewImageUrl.value = url;
            triggerDownloadPng(url, sale.invoice_no);
        }
    } catch (err) {
        alert('Gagal mengunduh gambar nota.');
    } finally {
        generatingImage.value = false;
    }
};
</script>

<template>
    <Head :title="isPembeli ? 'Nota Belanja Saya' : 'Daftar Transaksi'" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 class="text-xl font-bold text-slate-800">
                        {{ isPembeli ? 'Riwayat Nota Belanja Saya' : 'Daftar Transaksi Penjualan' }}
                    </h2>
                    <p class="text-xs text-slate-500">
                        {{ isPembeli
                            ? 'Klik "Pratinjau Nota" untuk melihat nota sebelum mengunduh Gambar (PNG) atau Dokumen (PDF).'
                            : 'Kelola riwayat penjualan, lihat pratinjau nota, atau download langsung dalam format Gambar / PDF.' }}
                    </p>
                </div>
                <Link v-if="!isPembeli" :href="route('sales.create')" class="inline-flex justify-center items-center px-4 py-2.5 bg-emerald-600 text-white text-sm font-semibold rounded-xl hover:bg-emerald-700 shadow-xs">
                    + Catat Penjualan
                </Link>
            </div>
        </template>

        <div class="py-6">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 space-y-4">
                <div v-if="$page.props.flash?.success" class="p-3.5 bg-emerald-50 border border-emerald-200 text-emerald-700 rounded-xl text-sm">
                    {{ $page.props.flash.success }}
                </div>

                <!-- Filter -->
                <div class="bg-white p-4 rounded-2xl shadow-xs border border-slate-200/80 flex flex-col sm:flex-row gap-3">
                    <input v-model="search" type="text" :placeholder="isPembeli ? 'Cari nomor nota...' : 'Cari no. nota atau nama client...'" class="flex-1 rounded-xl border-slate-300 text-sm" />
                    <input v-model="date" type="date" class="rounded-xl border-slate-300 text-sm" />
                    <button v-if="search || date" @click="search = ''; date = ''" class="px-3 py-2 text-xs text-slate-600 hover:bg-slate-100 rounded-xl">Reset</button>
                </div>

                <!-- List Transaksi -->
                <div class="space-y-3">
                    <div v-if="sales.data.length === 0" class="bg-white p-10 rounded-2xl border border-slate-200/80 text-center text-slate-400">
                        Belum ada data transaksi penjualan.
                    </div>

                    <div v-for="sale in sales.data" :key="sale.id" class="bg-white rounded-2xl shadow-xs border border-slate-200/80 overflow-hidden">
                        <div class="p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-mono text-xs font-bold px-2.5 py-0.5 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        {{ sale.invoice_no }}
                                    </span>
                                    <span class="font-bold text-slate-800">{{ sale.client?.name }}</span>
                                    <span class="text-xs text-slate-400">• {{ formatDate(sale.sold_at) }}</span>
                                </div>
                                <div class="text-xs text-slate-500">
                                    {{ sale.items.length }} item barang
                                    <span v-if="!isPembeli"> • Dicatat oleh: {{ sale.user?.name }}</span>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center justify-between sm:justify-end gap-3 border-t sm:border-t-0 pt-3 sm:pt-0">
                                <div class="text-left sm:text-right">
                                    <div class="text-xs text-slate-400">Total Tagihan</div>
                                    <div class="font-extrabold text-slate-900">{{ formatRupiah(sale.total) }}</div>
                                    <div v-if="canViewProfit" :class="sale.total_profit < 0 ? 'text-red-600' : 'text-emerald-600'" class="text-xs font-semibold">
                                        Untung: {{ formatRupiah(sale.total_profit) }}
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-center gap-1.5">
                                    <button
                                        @click="openReceiptPreview(sale)"
                                        class="px-3 py-1.5 text-xs font-semibold bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg shadow-2xs transition"
                                    >
                                        Pratinjau Nota
                                    </button>
                                    <button
                                        @click="quickDownloadPng(sale)"
                                        title="Langsung download Gambar PNG"
                                        class="px-2.5 py-1.5 text-xs font-semibold bg-emerald-50 text-emerald-700 hover:bg-emerald-100 border border-emerald-200 rounded-lg transition"
                                    >
                                        ↓ PNG
                                    </button>
                                    <a
                                        :href="route('sales.pdf', sale.id)"
                                        title="Langsung download Dokumen PDF"
                                        class="px-2.5 py-1.5 text-xs font-semibold bg-rose-50 text-rose-700 hover:bg-rose-100 border border-rose-200 rounded-lg transition"
                                    >
                                        ↓ PDF
                                    </a>
                                    <button
                                        @click="expandedId = expandedId === sale.id ? null : sale.id"
                                        class="px-3 py-1.5 text-xs font-medium bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg"
                                    >
                                        {{ expandedId === sale.id ? 'Tutup' : 'Rincian' }}
                                    </button>
                                    <Link v-if="sale.can_edit" :href="route('sales.edit', sale.id)" class="px-3 py-1.5 text-xs font-medium bg-sky-50 text-sky-700 hover:bg-sky-100 rounded-lg">
                                        Ubah
                                    </Link>
                                    <button v-if="sale.can_delete" @click="deleteSale(sale)" class="px-3 py-1.5 text-xs font-medium bg-red-50 text-red-600 hover:bg-red-100 rounded-lg">
                                        Hapus
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div v-if="expandedId === sale.id" class="border-t border-slate-100 bg-slate-50/70 px-4 py-3 sm:px-5 overflow-x-auto">
                            <table class="min-w-full text-xs">
                                <thead>
                                    <tr class="text-slate-500 border-b border-slate-200">
                                        <th class="py-2 text-left">Barang</th>
                                        <th class="py-2 text-right">Qty</th>
                                        <th v-if="canViewProfit" class="py-2 text-right">Modal</th>
                                        <th class="py-2 text-right">Harga Jual</th>
                                        <th class="py-2 text-right">Subtotal</th>
                                        <th v-if="canViewProfit" class="py-2 text-right">Untung</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-200/60">
                                    <tr v-for="item in sale.items" :key="item.id">
                                        <td class="py-2 font-medium text-slate-800">{{ item.product?.name }}</td>
                                        <td class="py-2 text-right">{{ item.qty }} {{ item.product?.unit }}</td>
                                        <td v-if="canViewProfit" class="py-2 text-right text-slate-500">{{ formatRupiah(item.cost_price) }}</td>
                                        <td class="py-2 text-right">{{ formatRupiah(item.sell_price) }}</td>
                                        <td class="py-2 text-right font-semibold">{{ formatRupiah(item.subtotal) }}</td>
                                        <td v-if="canViewProfit" :class="item.profit < 0 ? 'text-red-600' : 'text-emerald-600'" class="py-2 text-right font-semibold">
                                            {{ formatRupiah(item.profit) }}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div v-if="sales.links.length > 3" class="flex flex-wrap gap-1 justify-end pt-2">
                    <template v-for="(link, idx) in sales.links" :key="idx">
                        <Link
                            v-if="link.url"
                            :href="link.url"
                            v-html="link.label"
                            :class="link.active ? 'bg-emerald-600 text-white' : 'bg-white text-slate-600 hover:bg-slate-50'"
                            class="px-3 py-1.5 text-xs rounded-lg border border-slate-200"
                        />
                    </template>
                </div>
            </div>
        </div>

        <!-- Template Off-Screen Lebar Tetap 680px untuk Render Gambar PNG Tanpa Teks Bertumpuk -->
        <div v-if="receiptModalSale" class="fixed -left-[9999px] top-0 pointer-events-none" aria-hidden="true">
            <div
                ref="receiptRef"
                style="width: 680px; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; background: #ffffff; color: #1e293b; padding: 32px; box-sizing: border-box;"
            >
                <!-- Header Usaha (Table Layout supaya anti-wrap & anti-numpuk di html-to-image) -->
                <table style="width: 100%; border-collapse: collapse; border-bottom: 2.5px solid #059669; padding-bottom: 16px; margin-bottom: 20px;">
                    <tr>
                        <td style="width: 68px; vertical-align: middle; padding-bottom: 16px;">
                            <div style="width: 56px; height: 56px; border-radius: 14px; background-color: #059669; color: #ffffff; font-weight: 800; font-size: 18px; text-align: center; line-height: 56px; overflow: hidden; border: 1px solid #cbd5e1;">
                                <img v-if="settings.business_logo_url" :src="settings.business_logo_url" alt="Logo" style="width: 56px; height: 56px; object-fit: cover; display: block;" />
                                <span v-else>{{ settings.business_name?.substring(0, 2)?.toUpperCase() || 'DP' }}</span>
                            </div>
                        </td>
                        <td style="vertical-align: middle; padding-left: 8px; padding-bottom: 16px;">
                            <div style="font-size: 20px; font-weight: 800; color: #065f46; line-height: 1.3; white-space: nowrap;">
                                {{ settings.business_name || 'Dua Persada' }}
                            </div>
                            <div style="font-size: 12.5px; font-weight: 600; color: #059669; line-height: 1.35; margin-top: 2px;">
                                {{ settings.business_tagline || 'Sayur & Sembako' }}
                            </div>
                            <div v-if="settings.business_phone || settings.business_address" style="font-size: 11px; color: #64748b; line-height: 1.35; margin-top: 2px;">
                                {{ settings.business_address }}
                                {{ settings.business_address && settings.business_phone ? ' • ' : '' }}
                                {{ settings.business_phone ? 'WA: ' + settings.business_phone : '' }}
                            </div>
                        </td>
                        <td style="text-align: right; vertical-align: middle; padding-bottom: 16px; white-space: nowrap;">
                            <span style="display: inline-block; padding: 4px 10px; border-radius: 8px; background-color: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; font-weight: 700; font-size: 10.5px; letter-spacing: 0.6px; text-transform: uppercase;">
                                NOTA BELANJA
                            </span>
                            <div style="font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; font-size: 13px; font-weight: 700; color: #0f172a; margin-top: 6px;">
                                {{ receiptModalSale.invoice_no }}
                            </div>
                        </td>
                    </tr>
                </table>

                <!-- Info Client & Waktu -->
                <table style="width: 100%; border-collapse: collapse; background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; margin-bottom: 20px;">
                    <tr>
                        <td style="width: 56%; vertical-align: top; padding: 14px 16px;">
                            <div style="font-size: 10px; text-transform: uppercase; letter-spacing: 0.6px; color: #94a3b8; font-weight: 700; margin-bottom: 4px;">
                                PELANGGAN / CLIENT
                            </div>
                            <div style="font-size: 15px; font-weight: 800; color: #0f172a; line-height: 1.35;">
                                {{ receiptModalSale.client?.name }}
                            </div>
                            <div v-if="receiptModalSale.client?.phone" style="font-size: 12px; color: #475569; line-height: 1.4; margin-top: 2px;">
                                Telp: {{ receiptModalSale.client.phone }}
                            </div>
                            <div v-if="receiptModalSale.client?.address" style="font-size: 12px; color: #64748b; line-height: 1.4; margin-top: 1px;">
                                {{ receiptModalSale.client.address }}
                            </div>
                        </td>
                        <td style="width: 44%; vertical-align: top; text-align: right; padding: 14px 16px;">
                            <div style="font-size: 10px; text-transform: uppercase; letter-spacing: 0.6px; color: #94a3b8; font-weight: 700; margin-bottom: 4px;">
                                WAKTU TRANSAKSI
                            </div>
                            <div style="font-size: 13px; font-weight: 700; color: #1e293b; line-height: 1.35;">
                                {{ formatDate(receiptModalSale.sold_at) }} WIB
                            </div>
                            <div style="font-size: 12px; color: #64748b; line-height: 1.4; margin-top: 3px;">
                                Kasir: {{ receiptModalSale.user?.name }}
                            </div>
                        </td>
                    </tr>
                </table>

                <!-- Daftar Barang Dibeli -->
                <table style="width: 100%; border-collapse: collapse; margin-bottom: 18px; font-size: 12.5px;">
                    <thead>
                        <tr style="background-color: #f1f5f9; border-top: 1px solid #cbd5e1; border-bottom: 1px solid #cbd5e1; color: #475569;">
                            <th style="padding: 10px 10px; text-align: left; font-weight: 700;">Nama Barang</th>
                            <th style="padding: 10px 10px; text-align: right; font-weight: 700; white-space: nowrap;">Qty</th>
                            <th style="padding: 10px 10px; text-align: right; font-weight: 700; white-space: nowrap;">Harga</th>
                            <th style="padding: 10px 10px; text-align: right; font-weight: 700; white-space: nowrap;">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="item in receiptModalSale.items" :key="item.id" style="border-bottom: 1px solid #f1f5f9;">
                            <td style="padding: 10px 10px; font-weight: 600; color: #0f172a;">{{ item.product?.name }}</td>
                            <td style="padding: 10px 10px; text-align: right; color: #475569; white-space: nowrap;">{{ item.qty }} {{ item.product?.unit }}</td>
                            <td style="padding: 10px 10px; text-align: right; color: #475569; white-space: nowrap;">{{ formatRupiah(item.sell_price) }}</td>
                            <td style="padding: 10px 10px; text-align: right; font-weight: 700; color: #0f172a; white-space: nowrap;">{{ formatRupiah(item.subtotal) }}</td>
                        </tr>
                    </tbody>
                </table>

                <!-- Total Tagihan -->
                <table style="width: 100%; border-collapse: collapse; border-top: 2px dashed #cbd5e1; padding-top: 14px;">
                    <tr>
                        <td style="padding-top: 14px; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.6px; color: #64748b; white-space: nowrap;">
                            TOTAL TAGIHAN
                        </td>
                        <td style="padding-top: 14px; text-align: right; font-size: 24px; font-weight: 800; color: #047857; white-space: nowrap;">
                            {{ formatRupiah(receiptModalSale.total) }}
                        </td>
                    </tr>
                </table>

                <div style="text-align: center; font-size: 11.5px; color: #94a3b8; margin-top: 22px;">
                    Terima kasih telah berbelanja di {{ settings.business_name || 'Dua Persada' }}.
                </div>
            </div>
        </div>

        <!-- Modal Pratinjau Gambar & Download (PNG / PDF) -->
        <div
            v-if="receiptModalSale"
            @click.self="receiptModalSale = null"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4 overflow-y-auto"
        >
            <div class="bg-slate-100 rounded-2xl max-w-2xl w-full p-5 sm:p-6 space-y-4 shadow-2xl my-auto">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-bold text-slate-800">Pratinjau Nota Client ({{ receiptModalSale.invoice_no }})</h3>
                        <p class="text-xs text-slate-500">Periksa tampilan nota di bawah sebelum mengunduh Gambar (PNG) atau Dokumen (PDF).</p>
                    </div>
                    <button @click="receiptModalSale = null" class="w-8 h-8 rounded-xl bg-white text-slate-500 hover:text-slate-800 shadow-2xs flex items-center justify-center">
                        ✕
                    </button>
                </div>

                <!-- Pratinjau Hasil Render Gambar Nyata -->
                <div class="bg-white rounded-2xl border border-slate-200 p-3 flex items-center justify-center min-h-[260px] overflow-hidden shadow-inner">
                    <div v-if="generatingImage" class="py-12 text-center space-y-2">
                        <div class="w-7 h-7 border-3 border-emerald-600 border-t-transparent rounded-full animate-spin mx-auto"></div>
                        <div class="text-xs text-slate-500 font-medium">Menyiapkan pratinjau nota...</div>
                    </div>
                    <img
                        v-else-if="previewImageUrl"
                        :src="previewImageUrl"
                        alt="Pratinjau Nota"
                        class="w-full h-auto rounded-xl border border-slate-100 shadow-xs"
                    />
                </div>

                <!-- Tombol Aksi Download -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                    <button
                        type="button"
                        @click="downloadFromModal"
                        :disabled="generatingImage"
                        class="flex items-center justify-center gap-2 px-4 py-3 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl shadow-sm transition disabled:opacity-50"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                        <span>Download Gambar (PNG)</span>
                    </button>

                    <a
                        :href="route('sales.pdf', receiptModalSale.id)"
                        class="flex items-center justify-center gap-2 px-4 py-3 bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold rounded-xl shadow-sm transition"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                        </svg>
                        <span>Download Dokumen (PDF)</span>
                    </a>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
