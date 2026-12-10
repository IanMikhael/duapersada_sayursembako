<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    sale: { type: Object, default: null },
    products: Array,
    clients: Array,
    packages: { type: Array, default: () => [] },
    canViewProfit: Boolean,
    defaultDate: String,
});

const clientSearch = ref('');
const selectedPackageId = ref('');
const hasClients = computed(() => props.clients && props.clients.length > 0);

const form = useForm({
    sold_at: props.defaultDate,
    client_mode: props.sale ? 'existing' : (hasClients.value ? 'existing' : 'new'),
    client_id: props.sale?.client_id || (props.clients[0]?.id || ''),
    new_client: {
        name: '',
        phone: '',
        address: '',
        create_account: false,
        username: '',
        password: '',
    },
    items: props.sale?.items?.length
        ? props.sale.items.map(i => ({
            product_id: i.product_id,
            qty: i.qty,
            cost_price: i.cost_price,
            sell_price: i.sell_price,
        }))
        : [{ product_id: '', qty: 1, cost_price: 0, sell_price: 0 }],
});

const allErrorMessages = computed(() => Object.values(form.errors || {}));

const filteredClients = computed(() => {
    if (!clientSearch.value) return props.clients;
    const q = clientSearch.value.toLowerCase();
    return props.clients.filter(c =>
        c.name.toLowerCase().includes(q) || (c.phone && c.phone.includes(q))
    );
});

const formatRupiah = (val) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(val || 0);
};

const getProduct = (id) => props.products.find(p => p.id === Number(id));

const onProductChange = (index) => {
    const prod = getProduct(form.items[index].product_id);
    if (prod) {
        form.items[index].cost_price = prod.cost_price;
        form.items[index].sell_price = prod.sell_price;
    }
};

const applyPackage = () => {
    const pkg = props.packages.find(p => p.id === Number(selectedPackageId.value));
    if (!pkg) return;

    if (form.items.length === 1 && !form.items[0].product_id) {
        form.items = [];
    }

    pkg.items.forEach(pkgItem => {
        const prod = getProduct(pkgItem.product_id) || pkgItem.product;
        if (prod) {
            form.items.push({
                product_id: prod.id,
                qty: pkgItem.qty,
                cost_price: prod.cost_price,
                sell_price: pkgItem.custom_sell_price ?? prod.sell_price,
            });
        }
    });

    selectedPackageId.value = '';
};

const addItem = () => {
    form.items.push({ product_id: '', qty: 1, cost_price: 0, sell_price: 0 });
};

const removeItem = (idx) => {
    if (form.items.length > 1) {
        form.items.splice(idx, 1);
    }
};

const itemSubtotal = (item) => Math.round((Number(item.sell_price) || 0) * (Number(item.qty) || 0));
const itemProfit = (item) => itemSubtotal(item) - Math.round((Number(item.cost_price) || 0) * (Number(item.qty) || 0));

const grandTotal = computed(() => form.items.reduce((sum, i) => sum + itemSubtotal(i), 0));
const grandProfit = computed(() => form.items.reduce((sum, i) => sum + itemProfit(i), 0));

const submit = () => {
    if (props.sale) {
        form.put(route('sales.update', props.sale.id), {
            preserveScroll: true,
        });
    } else {
        form.post(route('sales.store'), {
            preserveScroll: true,
        });
    }
};
</script>

<template>
    <Head :title="sale ? 'Ubah Transaksi' : 'Catat Penjualan'" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-xl font-bold text-slate-800">
                        {{ sale ? `Ubah Nota ${sale.invoice_no}` : 'Catat Penjualan Baru' }}
                    </h2>
                    <p class="text-xs text-slate-500">Pilih client lama/baru, lalu pilih paket penjualan atau input barang satuan.</p>
                </div>
                <Link :href="route('sales.index')" class="text-sm font-medium text-slate-600 hover:text-slate-900">
                    ← Kembali
                </Link>
            </div>
        </template>

        <div class="py-6">
            <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8 space-y-4">
                <!-- Alert Validasi Error Jelas -->
                <div v-if="allErrorMessages.length > 0" class="p-4 rounded-2xl bg-red-50 border border-red-200 text-red-700 text-sm space-y-1">
                    <div class="font-bold">Transaksi belum dapat disimpan karena data berikut:</div>
                    <ul class="list-disc list-inside text-xs space-y-0.5">
                        <li v-for="(err, idx) in allErrorMessages" :key="idx">{{ err }}</li>
                    </ul>
                </div>

                <!-- Peringatan jika Master Barang masih kosong -->
                <div v-if="products.length === 0" class="p-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-800 text-sm flex items-center justify-between">
                    <span>Belum ada data barang aktif di Master Barang. Tambahkan barang terlebih dahulu sebelum mencatat penjualan.</span>
                    <Link :href="route('products.index')" class="px-3 py-1.5 bg-amber-600 text-white text-xs font-semibold rounded-xl shrink-0">
                        Ke Master Barang →
                    </Link>
                </div>

                <form @submit.prevent="submit" class="space-y-6">
                    <div class="bg-white p-5 sm:p-6 rounded-2xl shadow-xs border border-slate-200/80 space-y-5">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 pb-4">
                            <div>
                                <h3 class="font-bold text-slate-800">1. Informasi Pembeli & Tanggal</h3>
                                <p class="text-xs text-slate-500">Perubahan harga hanya memperbarui master jika tanggal transaksi hari ini.</p>
                            </div>
                            <div class="w-full sm:w-56">
                                <label class="block text-xs font-medium text-slate-600 mb-1">Tanggal & Jam</label>
                                <input v-model="form.sold_at" type="datetime-local" required class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500" />
                            </div>
                        </div>

                        <div v-if="!sale" class="flex gap-2 p-1 bg-slate-100 rounded-xl w-full sm:w-fit">
                            <button
                                type="button"
                                @click="form.client_mode = 'existing'"
                                :class="form.client_mode === 'existing' ? 'bg-white text-emerald-700 shadow-xs font-semibold' : 'text-slate-600'"
                                class="flex-1 sm:flex-none px-4 py-2 rounded-lg text-sm transition"
                            >
                                Client Lama ({{ clients.length }})
                            </button>
                            <button
                                type="button"
                                @click="form.client_mode = 'new'"
                                :class="form.client_mode === 'new' ? 'bg-white text-emerald-700 shadow-xs font-semibold' : 'text-slate-600'"
                                class="flex-1 sm:flex-none px-4 py-2 rounded-lg text-sm transition"
                            >
                                + Client Baru
                            </button>
                        </div>

                        <div v-if="form.client_mode === 'existing' || sale" class="space-y-2">
                            <label class="block text-sm font-medium text-slate-700">Pilih Client</label>
                            <input v-model="clientSearch" type="text" placeholder="Ketik cepat nama warung / nomor HP untuk menyaring..." class="w-full sm:w-80 rounded-xl border-slate-200 bg-slate-50 text-xs mb-1.5" />
                            <select v-model="form.client_id" :required="form.client_mode === 'existing'" class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                                <option value="" disabled>-- Pilih Client --</option>
                                <option v-for="c in filteredClients" :key="c.id" :value="c.id">
                                    {{ c.name }} {{ c.phone ? `(${c.phone})` : '' }} {{ c.user ? `[Akun: ${c.user.username}]` : '' }}
                                </option>
                            </select>
                            <p v-if="!hasClients" class="text-xs text-amber-700">
                                Daftar client masih kosong. Klik tab <b>"+ Client Baru"</b> di atas untuk menambah pembeli.
                            </p>
                            <p v-if="form.errors.client_id" class="text-xs text-red-600">{{ form.errors.client_id }}</p>
                        </div>

                        <div v-else class="p-4 rounded-xl bg-emerald-50/50 border border-emerald-200/80 space-y-4">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700">Nama Client / Toko *</label>
                                    <input v-model="form.new_client.name" type="text" :required="form.client_mode === 'new'" placeholder="Contoh: Warung Bu Ani" class="mt-1 w-full rounded-xl border-slate-300 text-sm" />
                                    <p v-if="form.errors['new_client.name']" class="text-xs text-red-600 mt-1">{{ form.errors['new_client.name'] }}</p>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700">No. HP / WhatsApp</label>
                                    <input v-model="form.new_client.phone" type="text" placeholder="0812..." class="mt-1 w-full rounded-xl border-slate-300 text-sm" />
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700">Alamat Singkat</label>
                                <input v-model="form.new_client.address" type="text" placeholder="Pasar / Jalan..." class="mt-1 w-full rounded-xl border-slate-300 text-sm" />
                            </div>

                            <div class="pt-2 border-t border-emerald-200/60 space-y-3">
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input v-model="form.new_client.create_account" type="checkbox" class="rounded border-slate-300 text-emerald-600" />
                                    <span class="text-sm font-medium text-slate-800">Sekaligus buatkan akun login agar client ini bisa cek nota sendiri</span>
                                </label>

                                <div v-if="form.new_client.create_account" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-xs font-medium text-slate-600">Username Pendek (Tanpa Spasi) *</label>
                                        <input v-model="form.new_client.username" type="text" :required="form.new_client.create_account" placeholder="Contoh: buani" class="mt-1 w-full rounded-xl border-slate-300 text-sm" />
                                        <p v-if="form.errors['new_client.username']" class="text-xs text-red-600 mt-1">{{ form.errors['new_client.username'] }}</p>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-slate-600">Password Awal (Min 6 karakter) *</label>
                                        <input v-model="form.new_client.password" type="text" :required="form.new_client.create_account" placeholder="Contoh: 123456" class="mt-1 w-full rounded-xl border-slate-300 text-sm" />
                                        <p v-if="form.errors['new_client.password']" class="text-xs text-red-600 mt-1">{{ form.errors['new_client.password'] }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white p-5 sm:p-6 rounded-2xl shadow-xs border border-slate-200/80 space-y-4">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <h3 class="font-bold text-slate-800">2. Daftar Barang Belanja</h3>
                            <div class="flex flex-wrap items-center gap-2">
                                <div v-if="packages.length > 0" class="flex items-center gap-1.5">
                                    <select v-model="selectedPackageId" class="rounded-xl border-sky-300 bg-sky-50/70 text-sky-900 text-xs font-medium">
                                        <option value="">-- Pilih Paket Siap Pakai --</option>
                                        <option v-for="pkg in packages" :key="pkg.id" :value="pkg.id">
                                            📦 {{ pkg.name }} ({{ pkg.items.length }} item)
                                        </option>
                                    </select>
                                    <button
                                        type="button"
                                        @click="applyPackage"
                                        :disabled="!selectedPackageId"
                                        class="px-3 py-1.5 bg-sky-600 text-white text-xs font-semibold rounded-xl hover:bg-sky-700 disabled:opacity-40"
                                    >
                                        Masukkan Paket
                                    </button>
                                </div>

                                <button type="button" @click="addItem" class="px-3.5 py-1.5 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 font-semibold text-xs rounded-xl border border-emerald-200">
                                    + Tambah Barang Satuan
                                </button>
                            </div>
                        </div>

                        <div class="space-y-3">
                            <div v-for="(item, idx) in form.items" :key="idx" class="p-4 rounded-xl bg-slate-50/80 border border-slate-200/80 space-y-3">
                                <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                                    <div class="sm:col-span-4">
                                        <label class="block text-xs font-medium text-slate-600 mb-1">Pilih Barang</label>
                                        <select v-model="item.product_id" @change="onProductChange(idx)" required class="w-full rounded-xl border-slate-300 text-sm">
                                            <option value="" disabled>-- Pilih Sayur / Sembako --</option>
                                            <option v-for="p in products" :key="p.id" :value="p.id">
                                                {{ p.name }} ({{ p.unit }})
                                            </option>
                                        </select>
                                    </div>

                                    <div class="sm:col-span-2">
                                        <label class="block text-xs font-medium text-slate-600 mb-1">
                                            Jumlah {{ getProduct(item.product_id) ? `(${getProduct(item.product_id).unit})` : '' }}
                                        </label>
                                        <input v-model.number="item.qty" type="number" step="0.001" min="0.001" required class="w-full rounded-xl border-slate-300 text-sm" />
                                    </div>

                                    <div class="sm:col-span-2">
                                        <label class="block text-xs font-medium text-slate-600 mb-1">Harga Modal (Rp)</label>
                                        <input v-model.number="item.cost_price" type="number" min="0" required class="w-full rounded-xl border-slate-300 text-sm" />
                                    </div>

                                    <div class="sm:col-span-2">
                                        <label class="block text-xs font-medium text-slate-600 mb-1">Harga Jual (Rp)</label>
                                        <input v-model.number="item.sell_price" type="number" min="0" required class="w-full rounded-xl border-slate-300 text-sm" />
                                    </div>

                                    <div class="sm:col-span-2 flex items-center justify-between sm:justify-end gap-2">
                                        <div class="text-right">
                                            <div class="text-[11px] text-slate-400">Subtotal</div>
                                            <div class="font-bold text-slate-800 text-sm">{{ formatRupiah(itemSubtotal(item)) }}</div>
                                        </div>
                                        <button v-if="form.items.length > 1" type="button" @click="removeItem(idx)" class="p-2 text-red-500 hover:bg-red-50 rounded-lg" title="Hapus baris">
                                            ✕
                                        </button>
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                                    <span v-if="item.sell_price < item.cost_price" class="text-amber-700 bg-amber-50 px-2.5 py-1 rounded-lg border border-amber-200">
                                        ⚠️ Harga jual di bawah modal! Tetap bisa disimpan.
                                    </span>
                                    <span v-else class="text-slate-400">Harga otomatis mengikuti master terakhir / harga paket.</span>

                                    <span v-if="canViewProfit" :class="itemProfit(item) < 0 ? 'text-red-600' : 'text-emerald-600'" class="font-semibold">
                                        Untung item: {{ formatRupiah(itemProfit(item)) }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="pt-4 border-t border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div class="flex flex-wrap gap-6">
                                <div>
                                    <div class="text-xs text-slate-500">Total Tagihan Client</div>
                                    <div class="text-2xl font-extrabold text-slate-900">{{ formatRupiah(grandTotal) }}</div>
                                </div>
                                <div v-if="canViewProfit">
                                    <div class="text-xs text-slate-500">Estimasi Untung Nota</div>
                                    <div :class="grandProfit < 0 ? 'text-red-600' : 'text-emerald-600'" class="text-2xl font-extrabold">
                                        {{ formatRupiah(grandProfit) }}
                                    </div>
                                </div>
                            </div>

                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="w-full sm:w-auto px-6 py-3 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl text-sm shadow-sm transition disabled:opacity-50"
                            >
                                {{ form.processing ? 'Menyimpan Transaksi...' : 'Simpan Transaksi' }}
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
