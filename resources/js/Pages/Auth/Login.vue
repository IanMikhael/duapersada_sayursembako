<script setup>
import Checkbox from '@/Components/Checkbox.vue';
import InputError from '@/Components/InputError.vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

defineProps({
    status: { type: String },
});

const page = usePage();
const settings = computed(() => page.props.settings || {});
const showPassword = ref(false);

const form = useForm({
    username: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <Head :title="`Masuk - ${settings.business_name || 'Dua Persada'}`" />

    <div class="min-h-screen bg-[#f2f6f3] flex items-center justify-center p-4 sm:p-6 lg:p-8">
        <div class="w-full max-w-4xl bg-white rounded-3xl shadow-xl border border-slate-200/80 overflow-hidden grid grid-cols-1 lg:grid-cols-12">
            <!-- Panel Kiri: Branding Usaha Modern -->
            <div class="lg:col-span-5 bg-gradient-to-br from-emerald-700 via-emerald-600 to-teal-700 text-white p-8 sm:p-10 flex flex-col justify-between relative overflow-hidden">
                <div class="absolute -top-16 -right-16 w-48 h-48 rounded-full bg-white/10 blur-xl pointer-events-none"></div>
                <div class="absolute -bottom-20 -left-16 w-56 h-56 rounded-full bg-emerald-950/20 blur-xl pointer-events-none"></div>

                <div class="relative z-10 space-y-6">
                    <!-- Logo Usaha Dinamis -->
                    <div class="w-20 h-20 rounded-2xl bg-white p-1.5 shadow-lg flex items-center justify-center overflow-hidden">
                        <img
                            v-if="settings.business_logo_url"
                            :src="settings.business_logo_url"
                            alt="Logo Usaha"
                            class="w-full h-full object-cover rounded-xl"
                        />
                        <div v-else class="w-full h-full rounded-xl bg-emerald-600 text-white font-extrabold text-2xl flex items-center justify-center">
                            {{ settings.business_name?.substring(0, 2)?.toUpperCase() || 'DP' }}
                        </div>
                    </div>

                    <div class="space-y-2">
                        <span class="inline-block px-3 py-1 rounded-full bg-white/15 text-emerald-50 text-[11px] font-semibold tracking-wider uppercase">
                            Sistem Pencatatan Usaha
                        </span>
                        <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight leading-snug">
                            {{ settings.business_name || 'Dua Persada' }}
                        </h1>
                        <p class="text-emerald-100 text-sm font-medium">
                            {{ settings.business_tagline || 'Sayur & Sembako' }}
                        </p>
                    </div>

                    <div class="pt-4 border-t border-white/15 space-y-2.5 text-xs text-emerald-50/90">
                        <div class="flex items-center gap-2.5">
                            <span class="w-5 h-5 rounded-full bg-white/15 flex items-center justify-center text-[11px] font-bold">✓</span>
                            <span>Pencatatan penjualan & paket barang cepat</span>
                        </div>
                        <div class="flex items-center gap-2.5">
                            <span class="w-5 h-5 rounded-full bg-white/15 flex items-center justify-center text-[11px] font-bold">✓</span>
                            <span>Cetak & download nota client (PNG & PDF)</span>
                        </div>
                        <div class="flex items-center gap-2.5">
                            <span class="w-5 h-5 rounded-full bg-white/15 flex items-center justify-center text-[11px] font-bold">✓</span>
                            <span>Laporan omzet & keuntungan akurat</span>
                        </div>
                    </div>
                </div>

                <div v-if="settings.business_address || settings.business_phone" class="relative z-10 pt-8 mt-8 border-t border-white/15 text-[11px] text-emerald-100/80 space-y-0.5">
                    <div v-if="settings.business_address">{{ settings.business_address }}</div>
                    <div v-if="settings.business_phone">Telp / WA: {{ settings.business_phone }}</div>
                </div>
            </div>

            <!-- Panel Kanan: Form Login -->
            <div class="lg:col-span-7 p-8 sm:p-10 lg:p-12 flex flex-col justify-center">
                <div class="max-w-md w-full mx-auto space-y-6">
                    <div>
                        <h2 class="text-2xl font-extrabold text-slate-900">Selamat Datang Kembali</h2>
                        <p class="text-sm text-slate-500 mt-1">Silakan masuk menggunakan username dan password akun Anda.</p>
                    </div>

                    <div v-if="status" class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-sm font-medium text-emerald-700">
                        {{ status }}
                    </div>

                    <div class="p-3.5 rounded-2xl bg-emerald-50/80 border border-emerald-200/80 text-xs text-emerald-900 leading-relaxed">
                        <b>Info Login:</b> Ketik <b>Username</b> pendek Anda (tanpa tanda @ atau spasi) dan <b>Password</b> yang diberikan admin.
                    </div>

                    <form @submit.prevent="submit" class="space-y-5">
                        <div>
                            <label for="username" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                                Username
                            </label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400">
                                    <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                    </svg>
                                </span>
                                <input
                                    id="username"
                                    type="text"
                                    v-model="form.username"
                                    required
                                    autofocus
                                    autocomplete="username"
                                    placeholder="Contoh: admin / busiti"
                                    class="w-full pl-10 pr-4 py-3 rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                                />
                            </div>
                            <InputError class="mt-1.5" :message="form.errors.username" />
                        </div>

                        <div>
                            <label for="password" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                                Password
                            </label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400">
                                    <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                    </svg>
                                </span>
                                <input
                                    id="password"
                                    :type="showPassword ? 'text' : 'password'"
                                    v-model="form.password"
                                    required
                                    autocomplete="current-password"
                                    placeholder="Masukkan password Anda"
                                    class="w-full pl-10 pr-11 py-3 rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                                />
                                <button
                                    type="button"
                                    @click="showPassword = !showPassword"
                                    class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-slate-600 text-xs font-semibold"
                                >
                                    {{ showPassword ? 'Tutup' : 'Lihat' }}
                                </button>
                            </div>
                            <InputError class="mt-1.5" :message="form.errors.password" />
                        </div>

                        <div class="flex items-center justify-between">
                            <label class="flex items-center cursor-pointer">
                                <Checkbox name="remember" v-model:checked="form.remember" />
                                <span class="ms-2 text-xs text-slate-600 font-medium">Ingat saya di perangkat ini</span>
                            </label>
                        </div>

                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="w-full py-3.5 px-4 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm rounded-xl shadow-md shadow-emerald-600/20 transition disabled:opacity-50"
                        >
                            {{ form.processing ? 'Memverifikasi Akun...' : 'Masuk Sekarang' }}
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</template>
