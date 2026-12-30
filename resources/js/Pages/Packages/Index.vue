<script setup>
import Pagination from '@/Components/Pagination.vue';
import CustomSelectModal from '@/Components/CustomSelectModal.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

const props = defineProps({
    packages: Object,
    products: Array,
    filters: Object,
});

const search = ref(props.filters.search || '');
const showModal = ref(false);
const editingPackage = ref(null);

const applySearch = () => {
    router.get(route('packages.index'), { search: search.value }, { preserveState: true, replace: true });
};

const resetSearch = () => {
    search.value = '';
    applySearch();
};

const form = useForm({
    name: '',
    description: '',
    is_active: true,
    items: [{ product_id: '', qty: 1, custom_sell_price: '' }],
});

const formatRupiah = (val) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(val || 0);
};

const getProduct = (id) => props.products.find(p => p.id === Number(id));

const packageEstimatedTotal = (pkg) => {
    return pkg.items.reduce((sum, i) => {
        const price = i.custom_sell_price ?? i.product?.sell_price ?? 0;
        return sum + Math.round(price * i.qty);
    }, 0);
};

const openCreate = () => {
    editingPackage.value = null;
    form.reset();
    form.clearErrors();
    form.is_active = true;
    form.items = [{ product_id: '', qty: 1, custom_sell_price: '' }];
    showModal.value = true;
};

const openEdit = (pkg) => {
    editingPackage.value = pkg;
    form.clearErrors();
    form.name = pkg.name;
    form.description = pkg.description || '';
    form.is_active = Boolean(pkg.is_active);
    form.items = pkg.items.map(i => ({
        product_id: i.product_id,
        qty: i.qty,
        custom_sell_price: i.custom_sell_price || '',
    }));
    showModal.value = true;
};

const addItem = () => {
    form.items.push({ product_id: '', qty: 1, custom_sell_price: '' });
};

const removeItem = (idx) => {
    if (form.items.length > 1) form.items.splice(idx, 1);
};

const submit = () => {
    if (editingPackage.value) {
        form.put(route('packages.update', editingPackage.value.id), {
            onSuccess: () => { showModal.value = false; },
        });
    } else {
        form.post(route('packages.store'), {
            onSuccess: () => { showModal.value = false; },
        });
    }
};

const deletePackage = (pkg) => {
    if (confirm(`Hapus paket "${pkg.name}"?`)) {
        router.delete(route('packages.destroy', pkg.id));
    }
};
</script>

<template>
    <Head title="Paket Penjualan" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 class="text-xl font-bold text-slate-800">Master Paket Penjualan</h2>
                    <p class="text-xs text-slate-500">Buat paket sayur/sembako siap pilih agar kasir tidak perlu menginput item satu per satu.</p>
                </div>
                <button @click="openCreate" class="inline-flex justify-center items-center px-4 py-2.5 bg-emerald-600 text-white text-sm font-semibold rounded-xl hover:bg-emerald-700 shadow-xs">
                    + Buat Paket Baru
                </button>
            </div>
        </template>

        <div class="py-6">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 space-y-4">
                <div v-if="$page.props.flash?.success" class="p-3.5 bg-emerald-50 border border-emerald-200 text-emerald-700 rounded-xl text-sm">
                    {{ $page.props.flash.success }}
                </div>

                <form @submit.prevent="applySearch" class="bg-white p-4 rounded-2xl shadow-xs border border-slate-200/80 flex flex-wrap items-center gap-2">
                    <input v-model="search" type="text" placeholder="Cari nama paket..." class="w-full sm:w-80 rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500" />
                    <button type="submit" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium rounded-xl shadow-xs">Cari</button>
                    <button v-if="search || props.filters.search" type="button" @click="resetSearch" class="px-3 py-2 text-xs text-slate-500 hover:text-slate-800 rounded-xl hover:bg-slate-100">Reset</button>
                </form>

                <div v-if="packages.data.length === 0" class="bg-white p-10 rounded-2xl border border-slate-200/80 text-center space-y-2">
                    <p class="text-slate-600 font-medium">Belum ada paket penjualan.</p>
                    <p class="text-xs text-slate-400">Contoh: Paket Sayur Asem, Paket Sembako Hemat, atau Paket Catering Harian.</p>
                </div>

                <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    <div v-for="pkg in packages.data" :key="pkg.id" class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex flex-col justify-between space-y-4">
                        <div class="space-y-3">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <h3 class="font-bold text-slate-800 text-base">{{ pkg.name }}</h3>
                                    <p v-if="pkg.description" class="text-xs text-slate-500 mt-0.5">{{ pkg.description }}</p>
                                </div>
                                <span :class="pkg.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500'" class="px-2.5 py-0.5 rounded-full text-xs font-medium shrink-0">
                                    {{ pkg.is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </div>

                            <div class="bg-slate-50 rounded-xl p-3 space-y-1.5 text-xs">
                                <div class="font-semibold text-slate-600">Isi Paket ({{ pkg.items.length }} barang):</div>
                                <div v-for="item in pkg.items" :key="item.id" class="flex justify-between text-slate-700">
                                    <span>• {{ item.product?.name }}</span>
                                    <span class="font-medium">{{ item.qty }} {{ item.product?.unit }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="pt-3 border-t border-slate-100 flex items-center justify-between">
                            <div>
                                <div class="text-[11px] text-slate-400">Estimasi Harga Paket</div>
                                <div class="font-bold text-emerald-700 text-sm">{{ formatRupiah(packageEstimatedTotal(pkg)) }}</div>
                            </div>
                            <div class="space-x-2 text-xs">
                                <button @click="openEdit(pkg)" class="text-emerald-600 hover:text-emerald-800 font-semibold">Ubah</button>
                                <button @click="deletePackage(pkg)" class="text-red-600 hover:text-red-800 font-semibold">Hapus</button>
                            </div>
                        </div>
                    </div>
                </div>

                <Pagination :paginator="packages" />
            </div>
        </div>

        <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-3 sm:p-4 overflow-y-auto">
            <div class="bg-white rounded-2xl max-w-xl w-full p-6 space-y-4 shadow-xl max-h-[90vh] overflow-y-auto">
                <h3 class="text-lg font-bold text-slate-800">
                    {{ editingPackage ? 'Ubah Paket Penjualan' : 'Buat Paket Penjualan Baru' }}
                </h3>

                <form @submit.prevent="submit" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Nama Paket *</label>
                        <input v-model="form.name" type="text" required placeholder="Contoh: Paket Sembako Hemat A" class="mt-1 w-full rounded-xl border-slate-300 text-sm" />
                        <p v-if="form.errors.name" class="text-xs text-red-600 mt-1">{{ form.errors.name }}</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700">Keterangan Singkat (Opsional)</label>
                        <input v-model="form.description" type="text" placeholder="Contoh: Cocok untuk kebutuhan dapur mingguan" class="mt-1 w-full rounded-xl border-slate-300 text-sm" />
                    </div>

                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <label class="block text-sm font-semibold text-slate-700">Daftar Barang dalam Paket</label>
                            <button type="button" @click="addItem" class="text-xs font-semibold text-emerald-600 hover:text-emerald-800">
                                + Tambah Barang
                            </button>
                        </div>

                        <div v-for="(item, idx) in form.items" :key="idx" class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 grid grid-cols-1 sm:grid-cols-12 gap-2 items-end">
                            <div class="sm:col-span-5">
                                <label class="block text-[11px] text-slate-500 mb-1">Barang</label>
                                <CustomSelectModal v-model="item.product_id" :options="products.map(p => ({ value: p.id, label: p.name, sublabel: 'Satuan: ' + p.unit, badge: p.sell_price ? 'Rp ' + Number(p.sell_price).toLocaleString('id-ID') : '' }))" placeholder="-- Pilih Barang --" title="Pilih Barang untuk Paket" search-placeholder="Cari nama barang..." />
                            </div>
                            <div class="sm:col-span-3">
                                <label class="block text-[11px] text-slate-500 mb-1">
                                    Takaran {{ getProduct(item.product_id) ? `(${getProduct(item.product_id).unit})` : '' }}
                                </label>
                                <input v-model.number="item.qty" type="number" step="0.001" min="0.001" required class="w-full rounded-xl border-slate-300 text-xs" />
                            </div>
                            <div class="sm:col-span-3">
                                <label class="block text-[11px] text-slate-500 mb-1">Harga Khusus (Opsional)</label>
                                <input v-model="item.custom_sell_price" type="number" min="0" placeholder="Default master" class="w-full rounded-xl border-slate-300 text-xs" />
                            </div>
                            <div class="sm:col-span-1 text-right">
                                <button v-if="form.items.length > 1" type="button" @click="removeItem(idx)" class="p-1.5 text-red-500 hover:bg-red-50 rounded-lg text-xs">✕</button>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <input id="pkg_active" v-model="form.is_active" type="checkbox" class="rounded border-slate-300 text-emerald-600" />
                        <label for="pkg_active" class="text-sm text-slate-700">Paket Aktif</label>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="showModal = false" class="px-4 py-2 text-sm text-slate-600 hover:bg-slate-100 rounded-xl">Batal</button>
                        <button type="submit" :disabled="form.processing" class="px-4 py-2 text-sm bg-emerald-600 text-white rounded-xl hover:bg-emerald-700 font-semibold">
                            Simpan Paket
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
