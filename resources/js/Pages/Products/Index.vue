<script setup>
import Pagination from '@/Components/Pagination.vue';
import CustomSelectModal from '@/Components/CustomSelectModal.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, router } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

const props = defineProps({
    products: Object,
    categories: Array,
    units: Array,
    unitList: Array,
    filters: Object,
});

const search = ref(props.filters.search || '');
const categoryId = ref(props.filters.category_id || '');
const showModal = ref(false);
const showCategoryModal = ref(false);
const showUnitModal = ref(false);
const showHistoryModal = ref(false);
const showStockModal = ref(false);
const stockProduct = ref(null);
const stockForm = useForm({
    type: 'add',
    qty: 1,
});
const openStockModal = (product) => {
    stockProduct.value = product;
    stockForm.type = 'add';
    stockForm.qty = 1;
    showStockModal.value = true;
};
const submitStock = () => {
    if (!stockProduct.value) return;
    stockForm.post(route('products.adjust-stock', stockProduct.value.id), {
        preserveScroll: true,
        onSuccess: () => { showStockModal.value = false; stockProduct.value = null; },
    });
};
const editingProduct = ref(null);
const selectedHistoryProduct = ref(null);

const applyFilter = () => {
    router.get(route('products.index'), {
        search: search.value,
        category_id: categoryId.value,
    }, { preserveState: true, replace: true });
};

watch(categoryId, applyFilter);

const units = computed(() => props.units || ['kg', 'ikat', 'liter']);

const form = useForm({
    category_id: '',
    name: '',
    unit: 'kg',
    cost_price: 0,
    sell_price: 0,
    is_active: true,
    track_stock: false,
    stock: 0,
});

const categoryForm = useForm({
    name: '',
});

const editingCategoryId = ref(null);
const editCategoryForm = useForm({
    name: '',
});

const unitForm = useForm({
    name: '',
});

const editingUnitId = ref(null);
const editUnitForm = useForm({
    name: '',
});

const formatRupiah = (val) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(val || 0);
};

const openCreate = () => {
    editingProduct.value = null;
    form.reset();
    form.clearErrors();
    form.category_id = props.categories[0]?.id || '';
    form.unit = units.value[0] || 'kg';
    form.is_active = true;
    form.track_stock = false;
    form.stock = 0;
    showModal.value = true;
};

const openEdit = (product) => {
    editingProduct.value = product;
    form.clearErrors();
    form.category_id = product.category_id;
    form.name = product.name;
    form.unit = product.unit;
    form.cost_price = product.cost_price;
    form.sell_price = product.sell_price;
    form.is_active = Boolean(product.is_active);
    form.track_stock = Boolean(product.track_stock);
    form.stock = Number(product.stock || 0);
    showModal.value = true;
};

const openHistory = (product) => {
    selectedHistoryProduct.value = product;
    showHistoryModal.value = true;
};

const submit = () => {
    if (editingProduct.value) {
        form.put(route('products.update', editingProduct.value.id), {
            onSuccess: () => { showModal.value = false; },
        });
    } else {
        form.post(route('products.store'), {
            onSuccess: () => { showModal.value = false; },
        });
    }
};

const submitCategory = () => {
    categoryForm.post(route('categories.store'), {
        preserveScroll: true,
        onSuccess: () => {
            categoryForm.reset();
        },
    });
};

const startEditCategory = (cat) => {
    editingCategoryId.value = cat.id;
    editCategoryForm.clearErrors();
    editCategoryForm.name = cat.name;
};

const cancelEditCategory = () => {
    editingCategoryId.value = null;
    editCategoryForm.reset();
    editCategoryForm.clearErrors();
};

const submitEditCategory = (cat) => {
    editCategoryForm.put(route('categories.update', cat.id), {
        preserveScroll: true,
        onSuccess: () => {
            editingCategoryId.value = null;
            editCategoryForm.reset();
        },
    });
};

const deleteCategory = (cat) => {
    if (confirm(`Hapus kategori "${cat.name}"?`)) {
        router.delete(route('categories.destroy', cat.id), {
            preserveScroll: true,
        });
    }
};

const submitUnit = () => {
    unitForm.post(route('units.store'), {
        preserveScroll: true,
        onSuccess: () => {
            unitForm.reset();
        },
    });
};

const startEditUnit = (unit) => {
    editingUnitId.value = unit.id;
    editUnitForm.clearErrors();
    editUnitForm.name = unit.name;
};

const cancelEditUnit = () => {
    editingUnitId.value = null;
    editUnitForm.reset();
    editUnitForm.clearErrors();
};

const submitEditUnit = (unit) => {
    editUnitForm.put(route('units.update', unit.id), {
        preserveScroll: true,
        onSuccess: () => {
            editingUnitId.value = null;
            editUnitForm.reset();
        },
    });
};

const deleteUnit = (unit) => {
    if (confirm(`Hapus satuan "${unit.name}"?`)) {
        router.delete(route('units.destroy', unit.id), {
            preserveScroll: true,
        });
    }
};
</script>

<template>
    <Head title="Master Barang" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 class="text-xl font-bold text-slate-800">Master Barang & Harga</h2>
                    <p class="text-xs text-slate-500">Setiap perubahan harga modal/jual otomatis tercatat di riwayat tanpa mengubah nota lama.</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <button @click="showCategoryModal = true" class="px-3.5 py-2 bg-white border border-slate-300 text-slate-700 text-sm font-medium rounded-xl hover:bg-slate-50">
                        Kelola Kategori
                    </button>
                    <button @click="showUnitModal = true" class="px-3.5 py-2 bg-white border border-slate-300 text-slate-700 text-sm font-medium rounded-xl hover:bg-slate-50">
                        Kelola Satuan
                    </button>
                    <button @click="openCreate" class="px-4 py-2 bg-emerald-600 text-white text-sm font-medium rounded-xl hover:bg-emerald-700 shadow-xs">
                        + Tambah Barang
                    </button>
                </div>
            </div>
        </template>

        <div class="py-6">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 space-y-4">
                <div v-if="$page.props.flash?.success" class="p-3.5 bg-emerald-50 border border-emerald-200 text-emerald-700 rounded-xl text-sm">
                    {{ $page.props.flash.success }}
                </div>

                <div class="bg-white p-4 rounded-2xl shadow-xs border border-slate-200/80 flex flex-col sm:flex-row gap-3">
                    <form @submit.prevent="applyFilter" class="flex flex-wrap sm:flex-nowrap items-center gap-2">
                        <input v-model="search" type="text" placeholder="Cari nama sayur atau sembako..." class="w-full sm:w-80 rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500" />
                        <button type="submit" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium rounded-xl shadow-xs shrink-0">Cari</button>
                    </form>
                    <div class="w-full sm:w-52"><CustomSelectModal v-model="categoryId" :options="[{ value: '', label: 'Semua Kategori' }, ...categories.map(cat => ({ value: cat.id, label: cat.name }))]" placeholder="Semua Kategori" title="Pilih Kategori Barang" search-placeholder="Cari kategori..." /></div>
                </div>

                <div class="bg-white rounded-2xl shadow-xs border border-slate-200/80 overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-4 py-3 text-left font-semibold text-slate-600">Nama Barang</th>
                                <th class="px-4 py-3 text-left font-semibold text-slate-600">Kategori</th>
                                <th class="px-4 py-3 text-center font-semibold text-slate-600">Stok</th>
                                <th class="px-4 py-3 text-right font-semibold text-slate-600">Harga Modal</th>
                                <th class="px-4 py-3 text-right font-semibold text-slate-600">Harga Jual</th>
                                <th class="px-4 py-3 text-right font-semibold text-slate-600">Estimasi Untung</th>
                                <th class="px-4 py-3 text-center font-semibold text-slate-600">Status</th>
                                <th class="px-4 py-3 text-right font-semibold text-slate-600">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="item in products.data" :key="item.id" class="hover:bg-slate-50/70">
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-slate-900">{{ item.name }}</div>
                                    <div class="text-xs text-slate-400">Satuan: {{ item.unit }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <span :class="item.category?.name === 'Sayur' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'" class="px-2.5 py-0.5 rounded-full text-xs font-medium">
                                        {{ item.category?.name }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right text-slate-600">{{ formatRupiah(item.cost_price) }}</td>
                                                                <td class="px-4 py-3 text-center">
                                    <div v-if="item.track_stock" class="inline-flex flex-col items-center gap-1">
                                        <span
                                            class="px-2 py-0.5 rounded-full text-xs font-bold"
                                            :class="Number(item.stock) > 0 ? 'bg-sky-50 text-sky-700 border border-sky-200' : 'bg-red-50 text-red-700 border border-red-200'"
                                        >
                                            {{ Number(item.stock) }} {{ item.unit }}
                                        </span>
                                        <button
                                            type="button"
                                            @click="openStockModal(item)"
                                            class="text-[11px] font-bold text-emerald-600 hover:underline"
                                        >
                                            ± Atur Stok
                                        </button>
                                    </div>
                                    <div v-else class="inline-flex flex-col items-center gap-1">
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-medium bg-slate-100 text-slate-500">
                                            Tanpa Stok
                                        </span>
                                        <button
                                            type="button"
                                            @click="openStockModal(item)"
                                            class="text-[11px] font-semibold text-slate-400 hover:text-emerald-600"
                                        >
                                            Aktifkan
                                        </button>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-right font-semibold text-slate-900">{{ formatRupiah(item.sell_price) }}</td>
                                <td class="px-4 py-3 text-right">
                                    <span :class="(item.sell_price - item.cost_price) < 0 ? 'text-red-600 font-semibold' : 'text-emerald-600 font-medium'">
                                        {{ formatRupiah(item.sell_price - item.cost_price) }} / {{ item.unit }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span :class="item.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500'" class="px-2.5 py-0.5 rounded-full text-xs font-medium">
                                        {{ item.is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                                    <button type="button" @click="openHistory(item)" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl bg-sky-50 hover:bg-sky-600 text-sky-700 hover:text-white border border-sky-200 hover:border-sky-600 text-xs font-bold transition active:scale-95 mr-1.5">Riwayat Harga</button>
                                    <button type="button" @click="openEdit(item)" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-600 text-emerald-700 hover:text-white border border-emerald-200 hover:border-emerald-600 text-xs font-bold transition active:scale-95">Ubah</button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <Pagination :paginator="products" />
            </div>
        </div>

        <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-3 sm:p-4 overflow-y-auto">
            <div class="bg-white rounded-2xl max-w-md w-full p-6 space-y-4 shadow-xl">
                <h3 class="text-lg font-bold text-slate-800">
                    {{ editingProduct ? 'Ubah Barang & Harga' : 'Tambah Barang Baru' }}
                </h3>

                <form @submit.prevent="submit" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Nama Barang</label>
                        <input v-model="form.name" type="text" required placeholder="Contoh: Cabai Rawit Merah" class="mt-1 w-full rounded-xl border-slate-300 text-sm" />
                        <p v-if="form.errors.name" class="text-xs text-red-600 mt-1">{{ form.errors.name }}</p>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm font-medium text-slate-700">Kategori</label>
                            <select v-model="form.category_id" required class="mt-1 w-full rounded-xl border-slate-300 text-sm">
                                <option v-for="cat in categories" :key="cat.id" :value="cat.id">{{ cat.name }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700">Satuan</label>
                            <select v-model="form.unit" required class="mt-1 w-full rounded-xl border-slate-300 text-sm">
                                <option v-for="u in units" :key="u" :value="u">{{ u }}</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm font-medium text-slate-700">Harga Modal (Rp)</label>
                            <input v-model.number="form.cost_price" type="number" min="0" required class="mt-1 w-full rounded-xl border-slate-300 text-sm" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700">Harga Jual (Rp)</label>
                            <input v-model.number="form.sell_price" type="number" min="0" required class="mt-1 w-full rounded-xl border-slate-300 text-sm" />
                        </div>
                    </div>

                    <div v-if="form.sell_price < form.cost_price" class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-800">
                        ⚠️ <b>Perhatian:</b> Harga jual lebih rendah dari harga modal (rugi {{ formatRupiah(form.cost_price - form.sell_price) }}/{{ form.unit }}). Data tetap bisa disimpan.
                    </div>

                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-3">
                        <div class="flex items-center gap-2">
                            <input id="prod_track_stock" v-model="form.track_stock" type="checkbox" class="rounded border-slate-300 text-emerald-600" />
                            <label for="prod_track_stock" class="text-sm font-semibold text-slate-800">Aktifkan Hitung Stok Fisik</label>
                        </div>
                        <div v-if="form.track_stock">
                            <label class="block text-xs font-medium text-slate-600">Stok Saat Ini ({{ form.unit || 'pcs' }})</label>
                            <input v-model.number="form.stock" type="number" step="0.001" min="0" class="mt-1 w-full rounded-xl border-slate-300 text-sm" />
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <input id="prod_active" v-model="form.is_active" type="checkbox" class="rounded border-slate-300 text-emerald-600" />
                        <label for="prod_active" class="text-sm text-slate-700">Barang Aktif Dijual</label>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="showModal = false" class="px-4 py-2 text-sm text-slate-600 hover:bg-slate-100 rounded-xl">Batal</button>
                        <button type="submit" :disabled="form.processing" class="px-4 py-2 text-sm bg-emerald-600 text-white rounded-xl hover:bg-emerald-700 font-medium">
                            Simpan Barang
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Kelola Kategori Dinamis -->
        <div v-if="showCategoryModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-3 sm:p-4 overflow-y-auto">
            <div class="bg-white rounded-2xl max-w-md w-full p-6 space-y-4 shadow-xl">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-bold text-slate-800">Kelola Kategori Barang</h3>
                    <button @click="showCategoryModal = false" class="text-slate-400 hover:text-slate-600 text-lg leading-none">&times;</button>
                </div>

                <form @submit.prevent="submitCategory" class="flex gap-2">
                    <div class="flex-1">
                        <input
                            v-model="categoryForm.name"
                            type="text"
                            required
                            placeholder="Kategori baru (mis: Bumbu Dapur, Buah)..."
                            class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                        />
                        <p v-if="categoryForm.errors.name" class="text-xs text-red-600 mt-1">{{ categoryForm.errors.name }}</p>
                    </div>
                    <button type="submit" :disabled="categoryForm.processing" class="px-4 py-2 h-fit bg-emerald-600 text-white text-sm font-medium rounded-xl hover:bg-emerald-700 disabled:opacity-50">
                        Tambah
                    </button>
                </form>

                <div class="divide-y divide-slate-100 border border-slate-200 rounded-xl overflow-hidden max-h-72 overflow-y-auto">
                    <div v-for="cat in categories" :key="cat.id" class="px-3 py-2.5 text-sm bg-white">
                        <form v-if="editingCategoryId === cat.id" @submit.prevent="submitEditCategory(cat)" class="space-y-1.5">
                            <div class="flex items-center gap-2">
                                <input
                                    v-model="editCategoryForm.name"
                                    type="text"
                                    required
                                    class="flex-1 rounded-lg border-slate-300 text-sm py-1.5 focus:border-emerald-500 focus:ring-emerald-500"
                                />
                                <button type="submit" :disabled="editCategoryForm.processing" class="text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 px-2.5 py-1.5 rounded-lg disabled:opacity-50">
                                    Simpan
                                </button>
                                <button type="button" @click="cancelEditCategory" class="text-xs font-medium text-slate-500 hover:bg-slate-100 px-2 py-1.5 rounded-lg">
                                    Batal
                                </button>
                            </div>
                            <p v-if="editCategoryForm.errors.name" class="text-xs text-red-600">{{ editCategoryForm.errors.name }}</p>
                        </form>
                        <div v-else class="flex items-center justify-between gap-2">
                            <div>
                                <span class="font-medium text-slate-800">{{ cat.name }}</span>
                                <span class="ml-2 text-xs text-slate-400">({{ cat.products_count ?? 0 }} barang)</span>
                            </div>
                            <div class="flex items-center gap-1">
                                <button
                                    type="button"
                                    @click="startEditCategory(cat)"
                                    class="text-xs font-medium text-emerald-700 hover:text-emerald-800 px-2 py-1 rounded-lg hover:bg-emerald-50"
                                >
                                    Edit
                                </button>
                                <button
                                    v-if="(cat.products_count ?? 0) === 0"
                                    type="button"
                                    @click="deleteCategory(cat)"
                                    class="text-xs font-medium text-red-600 hover:text-red-700 px-2 py-1 rounded-lg hover:bg-red-50"
                                >
                                    Hapus
                                </button>
                                <span v-else class="text-[11px] text-slate-400 px-1">Dipakai</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end pt-1">
                    <button type="button" @click="showCategoryModal = false" class="px-4 py-2 text-sm text-slate-600 hover:bg-slate-100 rounded-xl">Tutup</button>
                </div>
            </div>
        </div>

        <div v-if="showHistoryModal && selectedHistoryProduct" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-3 sm:p-4 overflow-y-auto">
            <div class="bg-white rounded-2xl max-w-md w-full p-6 space-y-4 shadow-xl">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-bold text-slate-800">Riwayat Harga: {{ selectedHistoryProduct.name }}</h3>
                    <button @click="showHistoryModal = false" class="text-slate-400 hover:text-slate-600">✕</button>
                </div>
                <div class="divide-y divide-slate-100 max-h-72 overflow-y-auto text-sm">
                    <div v-for="h in selectedHistoryProduct.price_histories" :key="h.id" class="py-2.5 flex justify-between items-center">
                        <div>
                            <div class="font-medium text-slate-800">Modal: {{ formatRupiah(h.cost_price) }} | Jual: {{ formatRupiah(h.sell_price) }}</div>
                            <div class="text-xs text-slate-400">Oleh: {{ h.user?.name || 'Sistem' }} • {{ new Date(h.created_at).toLocaleDateString('id-ID') }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
            <!-- Modal Atur Stok Cepat -->
        <div v-if="showStockModal && stockProduct" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-3 sm:p-4 overflow-y-auto">
            <div class="bg-white rounded-2xl w-full max-w-sm shadow-xl overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between bg-slate-50">
                    <div>
                        <h3 class="text-sm font-extrabold text-slate-900">Atur Stok Barang</h3>
                        <p class="text-xs text-slate-500">{{ stockProduct.name }} (Saat ini: {{ Number(stockProduct.stock || 0) }} {{ stockProduct.unit }})</p>
                    </div>
                    <button type="button" @click="showStockModal = false" class="text-slate-400 hover:text-slate-600 font-bold">✕</button>
                </div>
                <form @submit.prevent="submitStock" class="p-5 space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Aksi Stok</label>
                        <select v-model="stockForm.type" class="w-full rounded-xl border-slate-300 text-sm">
                            <option value="add">+ Tambah / Restok</option>
                            <option value="subtract">- Kurangi Stok</option>
                            <option value="set">= Set Jumlah Pasti</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Jumlah ({{ stockProduct.unit }})</label>
                        <input v-model.number="stockForm.qty" type="number" step="0.001" min="0" required class="w-full rounded-xl border-slate-300 text-sm" />
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="showStockModal = false" class="px-4 py-2 text-xs font-bold text-slate-600 hover:bg-slate-100 rounded-xl">Batal</button>
                        <button type="submit" :disabled="stockForm.processing" class="px-4 py-2 text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 rounded-xl disabled:opacity-50">
                            Simpan Stok
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Kelola Satuan Dinamis -->
        <div v-if="showUnitModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-3 sm:p-4 overflow-y-auto">
            <div class="bg-white rounded-2xl max-w-md w-full p-6 space-y-4 shadow-xl">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-bold text-slate-800">Kelola Satuan Barang</h3>
                    <button @click="showUnitModal = false" class="text-slate-400 hover:text-slate-600 text-lg leading-none">&times;</button>
                </div>

                <form @submit.prevent="submitUnit" class="flex gap-2">
                    <div class="flex-1">
                        <input
                            v-model="unitForm.name"
                            type="text"
                            required
                            placeholder="Satuan baru (mis: pcs, pack, dus, ikat)..."
                            class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                        />
                        <p v-if="unitForm.errors.name" class="text-xs text-red-600 mt-1">{{ unitForm.errors.name }}</p>
                    </div>
                    <button type="submit" :disabled="unitForm.processing" class="px-4 py-2 h-fit bg-emerald-600 text-white text-sm font-medium rounded-xl hover:bg-emerald-700 disabled:opacity-50">
                        Tambah
                    </button>
                </form>

                <div class="divide-y divide-slate-100 border border-slate-200 rounded-xl overflow-hidden max-h-72 overflow-y-auto">
                    <div v-for="u in unitList" :key="u.id" class="px-3 py-2.5 text-sm bg-white">
                        <form v-if="editingUnitId === u.id" @submit.prevent="submitEditUnit(u)" class="space-y-1.5">
                            <div class="flex items-center gap-2">
                                <input
                                    v-model="editUnitForm.name"
                                    type="text"
                                    required
                                    class="flex-1 rounded-lg border-slate-300 text-sm py-1.5 focus:border-emerald-500 focus:ring-emerald-500"
                                />
                                <button type="submit" :disabled="editUnitForm.processing" class="text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 px-2.5 py-1.5 rounded-lg disabled:opacity-50">
                                    Simpan
                                </button>
                                <button type="button" @click="cancelEditUnit" class="text-xs font-medium text-slate-500 hover:bg-slate-100 px-2 py-1.5 rounded-lg">
                                    Batal
                                </button>
                            </div>
                            <p v-if="editUnitForm.errors.name" class="text-xs text-red-600">{{ editUnitForm.errors.name }}</p>
                        </form>
                        <div v-else class="flex items-center justify-between gap-2">
                            <div>
                                <span class="font-medium text-slate-800">{{ u.name }}</span>
                                <span class="ml-2 text-xs text-slate-400">({{ u.products_count }} barang)</span>
                            </div>
                            <div class="flex items-center gap-1">
                                <button
                                    type="button"
                                    @click="startEditUnit(u)"
                                    class="text-xs font-medium text-emerald-700 hover:text-emerald-800 px-2 py-1 rounded-lg hover:bg-emerald-50"
                                >
                                    Edit
                                </button>
                                <button
                                    v-if="u.products_count === 0"
                                    type="button"
                                    @click="deleteUnit(u)"
                                    class="text-xs font-medium text-red-600 hover:text-red-700 px-2 py-1 rounded-lg hover:bg-red-50"
                                >
                                    Hapus
                                </button>
                                <span v-else class="text-[11px] text-slate-400 px-1">Dipakai</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end pt-1">
                    <button type="button" @click="showUnitModal = false" class="px-4 py-2 text-sm text-slate-600 hover:bg-slate-100 rounded-xl">Tutup</button>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
