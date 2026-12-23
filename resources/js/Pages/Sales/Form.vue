<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    sale: { type: Object, default: null },
    products: { type: Array, default: () => [] },
    clients: { type: Array, default: () => [] },
    packages: { type: Array, default: () => [] },
    canViewProfit: { type: Boolean, default: false },
    defaultDate: { type: String, required: true },
});

const isEdit = computed(() => !!props.sale);

const formatRupiah = (val) => {
    const num = Number(val || 0);
    return 'Rp ' + num.toLocaleString('id-ID');
};

const initialItems = props.sale
    ? props.sale.items.map((item) => ({
          is_custom: !!item.is_custom,
          product_id: item.product_id || '',
          item_name: item.item_name || item.product?.name || '',
          item_unit: item.item_unit || item.product?.unit || 'pcs',
          qty: Number(item.qty),
          cost_price: Number(item.cost_price),
          sell_price: Number(item.sell_price),
      }))
    : [
          {
              is_custom: false,
              product_id: '',
              item_name: '',
              item_unit: 'pcs',
              qty: 1,
              cost_price: 0,
              sell_price: 0,
          },
      ];

const form = useForm({
    sold_at: props.defaultDate,
    client_mode: 'existing',
    client_id: props.sale?.client_id || '',
    new_client: {
        name: '',
        phone: '',
        address: '',
        create_account: false,
        username: '',
        password: '',
    },
    payment_method: props.sale?.payment_method || 'cash',
    paid_amount: props.sale?.paid_amount ?? 0,
    due_date: props.sale?.due_date ? String(props.sale.due_date).substring(0, 10) : '',
    payment_notes: props.sale?.payment_notes || '',
    items: initialItems,
});

const selectedPackageId = ref('');

const addItemRow = (isCustom = false) => {
    form.items.push({
        is_custom: isCustom,
        product_id: '',
        item_name: '',
        item_unit: 'pcs',
        qty: 1,
        cost_price: 0,
        sell_price: 0,
    });
};

const removeItemRow = (index) => {
    if (form.items.length > 1) {
        form.items.splice(index, 1);
    }
};

const toggleCustomMode = (row) => {
    row.is_custom = !row.is_custom;
    if (row.is_custom) {
        row.product_id = '';
    } else {
        row.item_name = '';
        row.item_unit = 'pcs';
    }
};

const onSelectProduct = (row) => {
    const product = props.products.find((p) => p.id === Number(row.product_id));
    if (product) {
        row.item_name = product.name;
        row.item_unit = product.unit || 'pcs';
        row.cost_price = Number(product.cost_price || 0);
        row.sell_price = Number(product.sell_price || 0);
    }
};

const applyPackage = () => {
    if (!selectedPackageId.value) return;
    const pkg = props.packages.find((p) => p.id === Number(selectedPackageId.value));
    if (!pkg || !pkg.items?.length) return;

    const mapped = pkg.items.map((pi) => ({
        is_custom: false,
        product_id: pi.product_id,
        item_name: pi.product?.name || '',
        item_unit: pi.product?.unit || 'pcs',
        qty: Number(pi.qty || 1),
        cost_price: Number(pi.product?.cost_price || 0),
        sell_price: Number(pi.sell_price ?? pi.product?.sell_price ?? 0),
    }));

    if (form.items.length === 1 && !form.items[0].product_id && !form.items[0].item_name) {
        form.items = mapped;
    } else {
        form.items.push(...mapped);
    }
    selectedPackageId.value = '';
};

const grandTotal = computed(() =>
    form.items.reduce((sum, row) => sum + Math.round(Number(row.qty || 0) * Number(row.sell_price || 0)), 0)
);

const grandCost = computed(() =>
    form.items.reduce((sum, row) => sum + Math.round(Number(row.qty || 0) * Number(row.cost_price || 0)), 0)
);

const grandProfit = computed(() => grandTotal.value - grandCost.value);

const isCreditOrKasbon = computed(() => ['credit', 'kasbon'].includes(form.payment_method));

const effectivePaid = computed(() => {
    if (!isCreditOrKasbon.value) return grandTotal.value;
    return Math.min(grandTotal.value, Math.max(0, Number(form.paid_amount || 0)));
});

const remainingAmount = computed(() => Math.max(0, grandTotal.value - effectivePaid.value));

const submit = () => {
    if (!isCreditOrKasbon.value) {
        form.paid_amount = grandTotal.value;
        form.due_date = '';
    }
    if (isEdit.value) {
        form.put(route('sales.update', props.sale.id));
    } else {
        form.post(route('sales.store'));
    }
};
</script>

<template>
    <Head :title="isEdit ? 'Edit Transaksi Penjualan' : 'Catat Transaksi Penjualan'" />

    <AuthenticatedLayout>
        <div class="max-w-5xl mx-auto space-y-6">
            <!-- Header -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h1 class="text-2xl font-extrabold text-slate-900">
                        {{ isEdit ? `Edit Transaksi ${sale.invoice_no}` : 'Catat Penjualan Baru' }}
                    </h1>
                    <p class="text-sm text-slate-500 mt-0.5">
                        Mendukung <b>Master Barang</b> maupun <b>Transaksi Tanpa Stok (Custom)</b> serta pembayaran <b>Cash / Transfer / Credit / Kasbon</b>.
                    </p>
                </div>
                <Link
                    :href="route('sales.index')"
                    class="inline-flex items-center justify-center px-4 py-2 rounded-xl border border-slate-300 bg-white text-sm font-semibold text-slate-700 hover:bg-slate-50"
                >
                    ← Kembali ke Daftar
                </Link>
            </div>

            <form @submit.prevent="submit" class="space-y-6">
                <!-- 1. Info Tanggal & Client -->
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 sm:p-6 space-y-5">
                    <h2 class="text-base font-bold text-slate-900">1. Informasi Waktu & Client</h2>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                                Tanggal & Jam Transaksi
                            </label>
                            <input
                                type="datetime-local"
                                v-model="form.sold_at"
                                required
                                class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                            />
                            <InputError :message="form.errors.sold_at" class="mt-1" />
                        </div>

                        <div v-if="!isEdit">
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                                Mode Client
                            </label>
                            <div class="grid grid-cols-2 gap-2">
                                <button
                                    type="button"
                                    @click="form.client_mode = 'existing'"
                                    :class="form.client_mode === 'existing' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white text-slate-700 border-slate-300'"
                                    class="py-2.5 px-3 rounded-xl border text-xs font-bold transition"
                                >
                                    Client Terdaftar
                                </button>
                                <button
                                    type="button"
                                    @click="form.client_mode = 'new'"
                                    :class="form.client_mode === 'new' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white text-slate-700 border-slate-300'"
                                    class="py-2.5 px-3 rounded-xl border text-xs font-bold transition"
                                >
                                    + Client Baru
                                </button>
                            </div>
                        </div>
                    </div>

                    <div v-if="form.client_mode === 'existing' || isEdit">
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                            Pilih Client / Pembeli
                        </label>
                        <select
                            v-model="form.client_id"
                            required
                            class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                        >
                            <option value="">-- Pilih Client --</option>
                            <option v-for="c in clients" :key="c.id" :value="c.id">
                                {{ c.name }} {{ c.phone ? `(${c.phone})` : '' }}
                            </option>
                        </select>
                        <InputError :message="form.errors.client_id" class="mt-1" />
                    </div>

                    <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-4 p-4 rounded-xl bg-slate-50 border border-slate-200">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Nama Client Baru *</label>
                            <input type="text" v-model="form.new_client.name" required class="w-full rounded-xl border-slate-300 text-sm" placeholder="Contoh: Warung Bu Siti" />
                            <InputError :message="form.errors['new_client.name']" class="mt-1" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">No. HP / WA</label>
                            <input type="text" v-model="form.new_client.phone" class="w-full rounded-xl border-slate-300 text-sm" placeholder="0812..." />
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-bold text-slate-600 mb-1">Alamat</label>
                            <input type="text" v-model="form.new_client.address" class="w-full rounded-xl border-slate-300 text-sm" placeholder="Alamat pengantaran" />
                        </div>
                        <div class="md:col-span-2 flex items-center gap-2">
                            <input id="create_acc" type="checkbox" v-model="form.new_client.create_account" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500" />
                            <label for="create_acc" class="text-xs font-semibold text-slate-700">Sekaligus buatkan akun login untuk pembeli ini</label>
                        </div>
                        <template v-if="form.new_client.create_account">
                            <div>
                                <label class="block text-xs font-bold text-slate-600 mb-1">Username *</label>
                                <input type="text" v-model="form.new_client.username" class="w-full rounded-xl border-slate-300 text-sm" placeholder="busiti" />
                                <InputError :message="form.errors['new_client.username']" class="mt-1" />
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-600 mb-1">Password *</label>
                                <input type="password" v-model="form.new_client.password" class="w-full rounded-xl border-slate-300 text-sm" placeholder="Minimal 6 karakter" />
                                <InputError :message="form.errors['new_client.password']" class="mt-1" />
                            </div>
                        </template>
                    </div>
                </div>

                <!-- 2. Daftar Barang (Master & Tanpa Stok / Custom) -->
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 sm:p-6 space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <div>
                            <h2 class="text-base font-bold text-slate-900">2. Rincian Barang Dijual</h2>
                            <p class="text-xs text-slate-500">Klik tombol <b>Mode Custom</b> pada baris barang untuk transaksi tanpa stok / barang bebas.</p>
                        </div>

                        <div v-if="packages.length" class="flex items-center gap-2">
                            <select v-model="selectedPackageId" class="rounded-xl border-slate-300 text-xs py-2">
                                <option value="">+ Muat Paket...</option>
                                <option v-for="pkg in packages" :key="pkg.id" :value="pkg.id">{{ pkg.name }}</option>
                            </select>
                            <button type="button" @click="applyPackage" class="px-3 py-2 rounded-xl bg-slate-800 text-white text-xs font-bold hover:bg-slate-900">
                                Terapkan
                            </button>
                        </div>
                    </div>

                    <div class="space-y-3">
                        <div
                            v-for="(row, idx) in form.items"
                            :key="idx"
                            class="p-4 rounded-2xl border transition"
                            :class="row.is_custom ? 'bg-amber-50/50 border-amber-200' : 'bg-slate-50/70 border-slate-200'"
                        >
                            <div class="flex items-center justify-between gap-2 mb-3">
                                <div class="flex items-center gap-2">
                                    <span class="text-xs font-extrabold text-slate-500">#{{ idx + 1 }}</span>
                                    <button
                                        type="button"
                                        @click="toggleCustomMode(row)"
                                        class="px-2.5 py-1 rounded-lg text-[11px] font-bold border transition"
                                        :class="row.is_custom ? 'bg-amber-500 text-white border-amber-600' : 'bg-white text-slate-600 border-slate-300 hover:bg-slate-100'"
                                    >
                                        {{ row.is_custom ? '✓ Mode Tanpa Stok / Custom' : 'Ganti ke Tanpa Stok / Custom' }}
                                    </button>
                                </div>
                                <button
                                    v-if="form.items.length > 1"
                                    type="button"
                                    @click="removeItemRow(idx)"
                                    class="text-xs font-bold text-red-600 hover:text-red-700"
                                >
                                    Hapus
                                </button>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                                <!-- Jika Master Barang -->
                                <div v-if="!row.is_custom" class="sm:col-span-5">
                                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Pilih Master Barang</label>
                                    <select
                                        v-model="row.product_id"
                                        @change="onSelectProduct(row)"
                                        required
                                        class="w-full rounded-xl border-slate-300 text-xs focus:border-emerald-500 focus:ring-emerald-500"
                                    >
                                        <option value="">-- Pilih Barang --</option>
                                        <option v-for="p in products" :key="p.id" :value="p.id">
                                            {{ p.name }} ({{ p.unit }}) - {{ formatRupiah(p.sell_price) }}
                                        </option>
                                    </select>
                                    <InputError :message="form.errors[`items.${idx}.product_id`]" class="mt-1" />
                                </div>

                                <!-- Jika Custom / Tanpa Stok -->
                                <template v-else>
                                    <div class="sm:col-span-3">
                                        <label class="block text-[11px] font-bold text-amber-800 mb-1">Nama Barang (Bebas) *</label>
                                        <input
                                            type="text"
                                            v-model="row.item_name"
                                            required
                                            placeholder="Misal: Sayur Titipan / Ongkir"
                                            class="w-full rounded-xl border-amber-300 text-xs focus:border-amber-500 focus:ring-amber-500"
                                        />
                                        <InputError :message="form.errors[`items.${idx}.item_name`]" class="mt-1" />
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="block text-[11px] font-bold text-amber-800 mb-1">Satuan</label>
                                        <input
                                            type="text"
                                            v-model="row.item_unit"
                                            placeholder="pcs / kg / ikat"
                                            class="w-full rounded-xl border-amber-300 text-xs focus:border-amber-500 focus:ring-amber-500"
                                        />
                                    </div>
                                </template>

                                <div class="sm:col-span-2">
                                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Qty</label>
                                    <input
                                        type="number"
                                        step="0.001"
                                        min="0.001"
                                        v-model="row.qty"
                                        required
                                        class="w-full rounded-xl border-slate-300 text-xs focus:border-emerald-500 focus:ring-emerald-500"
                                    />
                                </div>

                                <div class="sm:col-span-2" v-if="canViewProfit">
                                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Modal / Satuan</label>
                                    <input
                                        type="number"
                                        min="0"
                                        v-model="row.cost_price"
                                        required
                                        class="w-full rounded-xl border-slate-300 text-xs focus:border-emerald-500 focus:ring-emerald-500"
                                    />
                                </div>

                                <div :class="canViewProfit ? 'sm:col-span-3' : 'sm:col-span-5'">
                                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Harga Jual / Satuan</label>
                                    <input
                                        type="number"
                                        min="0"
                                        v-model="row.sell_price"
                                        required
                                        class="w-full rounded-xl border-slate-300 text-xs focus:border-emerald-500 focus:ring-emerald-500"
                                    />
                                </div>
                            </div>

                            <div class="mt-2.5 flex items-center justify-end gap-4 text-xs">
                                <span v-if="canViewProfit" class="text-slate-500">
                                    Untung Baris:
                                    <b class="text-emerald-600">
                                        {{ formatRupiah(Math.round((row.sell_price - row.cost_price) * row.qty)) }}
                                    </b>
                                </span>
                                <span class="text-slate-700 font-bold">
                                    Subtotal: {{ formatRupiah(Math.round(row.sell_price * row.qty)) }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-2 pt-1">
                        <button
                            type="button"
                            @click="addItemRow(false)"
                            class="px-4 py-2 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-bold hover:bg-emerald-100"
                        >
                            + Tambah Barang Master
                        </button>
                        <button
                            type="button"
                            @click="addItemRow(true)"
                            class="px-4 py-2 rounded-xl bg-amber-50 text-amber-800 border border-amber-200 text-xs font-bold hover:bg-amber-100"
                        >
                            + Tambah Tanpa Stok / Custom
                        </button>
                    </div>
                </div>

                <!-- 3. Metode Pembayaran Detail -->
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 sm:p-6 space-y-5">
                    <h2 class="text-base font-bold text-slate-900">3. Metode Pembayaran & Ringkasan</h2>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                        <button
                            type="button"
                            v-for="m in [
                                { id: 'cash', label: 'Cash / Tunai', desc: 'Lunas di tempat' },
                                { id: 'transfer', label: 'Transfer / QRIS', desc: 'Lunas via bank' },
                                { id: 'credit', label: 'Credit / Tempo', desc: 'Jatuh tempo' },
                                { id: 'kasbon', label: 'Kasbon', desc: 'Bon langganan' },
                            ]"
                            :key="m.id"
                            @click="form.payment_method = m.id"
                            class="p-3 rounded-xl border text-left transition"
                            :class="
                                form.payment_method === m.id
                                    ? 'bg-emerald-600 text-white border-emerald-600 shadow-sm'
                                    : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50'
                            "
                        >
                            <div class="text-xs font-extrabold">{{ m.label }}</div>
                            <div class="text-[11px] mt-0.5" :class="form.payment_method === m.id ? 'text-emerald-100' : 'text-slate-400'">
                                {{ m.desc }}
                            </div>
                        </button>
                    </div>

                    <!-- Opsi khusus Credit / Kasbon -->
                    <div v-if="isCreditOrKasbon" class="grid grid-cols-1 sm:grid-cols-3 gap-4 p-4 rounded-xl bg-amber-50/70 border border-amber-200">
                        <div>
                            <label class="block text-xs font-bold text-amber-900 mb-1">DP / Dibayar Awal (Rp)</label>
                            <input
                                type="number"
                                min="0"
                                :max="grandTotal"
                                v-model="form.paid_amount"
                                class="w-full rounded-xl border-amber-300 text-sm focus:border-amber-500 focus:ring-amber-500"
                                placeholder="0 jika belum bayar"
                            />
                            <InputError :message="form.errors.paid_amount" class="mt-1" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-amber-900 mb-1">Tanggal Jatuh Tempo</label>
                            <input
                                type="date"
                                v-model="form.due_date"
                                class="w-full rounded-xl border-amber-300 text-sm focus:border-amber-500 focus:ring-amber-500"
                            />
                            <InputError :message="form.errors.due_date" class="mt-1" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-amber-900 mb-1">Catatan Pembayaran</label>
                            <input
                                type="text"
                                v-model="form.payment_notes"
                                placeholder="Misal: bayar minggu depan"
                                class="w-full rounded-xl border-amber-300 text-sm focus:border-amber-500 focus:ring-amber-500"
                            />
                        </div>
                    </div>

                    <div v-else>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Catatan Pembayaran (Opsional)</label>
                        <input
                            type="text"
                            v-model="form.payment_notes"
                            placeholder="Misal: transfer BCA a.n. Budi"
                            class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                        />
                    </div>

                    <!-- Ringkasan Akhir -->
                    <div class="rounded-2xl bg-slate-900 text-white p-5 grid grid-cols-2 sm:grid-cols-4 gap-4 items-center">
                        <div>
                            <div class="text-[11px] text-slate-400 uppercase font-bold">Total Tagihan</div>
                            <div class="text-xl font-extrabold">{{ formatRupiah(grandTotal) }}</div>
                        </div>
                        <div v-if="canViewProfit">
                            <div class="text-[11px] text-slate-400 uppercase font-bold">Estimasi Untung</div>
                            <div class="text-lg font-extrabold text-emerald-400">{{ formatRupiah(grandProfit) }}</div>
                        </div>
                        <div>
                            <div class="text-[11px] text-slate-400 uppercase font-bold">Dibayar Awal</div>
                            <div class="text-lg font-extrabold text-sky-300">{{ formatRupiah(effectivePaid) }}</div>
                        </div>
                        <div>
                            <div class="text-[11px] text-slate-400 uppercase font-bold">Sisa Tagihan</div>
                            <div class="text-lg font-extrabold" :class="remainingAmount > 0 ? 'text-amber-400' : 'text-emerald-400'">
                                {{ remainingAmount > 0 ? formatRupiah(remainingAmount) : 'LUNAS' }}
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end gap-3">
                        <Link
                            :href="route('sales.index')"
                            class="px-5 py-3 rounded-xl border border-slate-300 text-sm font-bold text-slate-700 hover:bg-slate-50"
                        >
                            Batal
                        </Link>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="px-6 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-extrabold shadow-md shadow-emerald-600/20 disabled:opacity-50"
                        >
                            {{ form.processing ? 'Menyimpan...' : isEdit ? 'Simpan Perubahan' : 'Simpan Transaksi' }}
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
