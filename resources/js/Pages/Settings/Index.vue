<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    settings: Object,
});

const logoPreview = ref(props.settings.business_logo_url || null);

const form = useForm({
    business_name: props.settings.business_name || 'Dua Persada',
    business_tagline: props.settings.business_tagline || 'Sayur & Sembako',
    business_phone: props.settings.business_phone || '',
    business_address: props.settings.business_address || '',
    logo: null,
    remove_logo: false,
});

const onLogoSelected = (e) => {
    const file = e.target.files[0];
    if (!file) return;
    form.logo = file;
    form.remove_logo = false;
    logoPreview.value = URL.createObjectURL(file);
};

const clearLogo = () => {
    form.logo = null;
    form.remove_logo = true;
    logoPreview.value = null;
};

const submit = () => {
    form.post(route('settings.update'), {
        forceFormData: true,
    });
};
</script>

<template>
    <Head title="Pengaturan Dasar Usaha" />

    <AuthenticatedLayout>
        <template #header>
            <div>
                <h2 class="text-xl font-bold text-slate-800">Pengaturan Dasar & Logo Usaha</h2>
                <p class="text-xs text-slate-500">Ubah identitas toko, logo aplikasi, kontak, dan alamat yang tampil di seluruh sistem serta laporan.</p>
            </div>
        </template>

        <div class="py-6">
            <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8 space-y-5">
                <div v-if="$page.props.flash?.success" class="p-3.5 bg-emerald-50 border border-emerald-200 text-emerald-700 rounded-xl text-sm font-medium">
                    {{ $page.props.flash.success }}
                </div>

                <form @submit.prevent="submit" class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs space-y-6">
                    <!-- Logo Upload Section -->
                    <div class="pb-5 border-b border-slate-100">
                        <label class="block text-sm font-bold text-slate-800 mb-3">Logo Usaha / Aplikasi</label>
                        <div class="flex flex-col sm:flex-row sm:items-center gap-5">
                            <div class="w-24 h-24 rounded-2xl border-2 border-dashed border-slate-300 bg-slate-50 flex items-center justify-center overflow-hidden shrink-0">
                                <img v-if="logoPreview" :src="logoPreview" alt="Logo Usaha" class="w-full h-full object-cover" />
                                <span v-else class="text-2xl font-extrabold text-emerald-600">
                                    {{ form.business_name?.substring(0, 2)?.toUpperCase() || 'DP' }}
                                </span>
                            </div>

                            <div class="space-y-2">
                                <div class="flex flex-wrap gap-2">
                                    <label class="cursor-pointer px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-xl shadow-xs transition">
                                        <span>Pilih File Logo</span>
                                        <input type="file" accept="image/png,image/jpeg,image/webp" class="hidden" @change="onLogoSelected" />
                                    </label>
                                    <button
                                        v-if="logoPreview"
                                        type="button"
                                        @click="clearLogo"
                                        class="px-3.5 py-2 bg-red-50 text-red-600 hover:bg-red-100 text-xs font-semibold rounded-xl"
                                    >
                                        Hapus Logo
                                    </button>
                                </div>
                                <p class="text-xs text-slate-400">Format PNG, JPG, atau WebP (Maksimal 2 MB). Disarankan rasio persegi 1:1.</p>
                                <p v-if="form.errors.logo" class="text-xs text-red-600">{{ form.errors.logo }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Identitas Usaha -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-700">Nama Usaha *</label>
                            <input v-model="form.business_name" type="text" required class="mt-1 w-full rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500" />
                            <p v-if="form.errors.business_name" class="text-xs text-red-600 mt-1">{{ form.errors.business_name }}</p>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-slate-700">Tagline / Sub-Judul</label>
                            <input v-model="form.business_tagline" type="text" placeholder="Sayur & Sembako" class="mt-1 w-full rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500" />
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700">No. Telepon / WhatsApp Toko</label>
                        <input v-model="form.business_phone" type="text" placeholder="0812-3456-7890" class="mt-1 w-full rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500" />
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700">Alamat Usaha</label>
                        <textarea v-model="form.business_address" rows="3" placeholder="Alamat lengkap kios atau gudang..." class="mt-1 w-full rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"></textarea>
                    </div>

                    <div class="pt-2 flex justify-end">
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="px-6 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold rounded-xl shadow-xs transition disabled:opacity-50"
                        >
                            {{ form.processing ? 'Menyimpan...' : 'Simpan Pengaturan' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
