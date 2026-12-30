<script setup>
import { router } from '@inertiajs/vue3';
import { onBeforeUnmount, onMounted, ref } from 'vue';

const isLoading = ref(false);
let showTimer = null;
let removeStart = null;
let removeFinish = null;
let removeCancel = null;
let removeError = null;

const startLoading = () => {
    clearTimeout(showTimer);
    showTimer = setTimeout(() => {
        isLoading.value = true;
    }, 180);
};

const stopLoading = () => {
    clearTimeout(showTimer);
    isLoading.value = false;
};

onMounted(() => {
    removeStart = router.on('start', startLoading);
    removeFinish = router.on('finish', stopLoading);
    removeCancel = router.on('cancel', stopLoading);
    removeError = router.on('error', stopLoading);
});

onBeforeUnmount(() => {
    clearTimeout(showTimer);
    if (removeStart) removeStart();
    if (removeFinish) removeFinish();
    if (removeCancel) removeCancel();
    if (removeError) removeError();
});
</script>

<template>
    <Transition
        enter-active-class="transition duration-200 ease-out"
        enter-from-class="opacity-0"
        enter-to-class="opacity-100"
        leave-active-class="transition duration-150 ease-in"
        leave-from-class="opacity-100"
        leave-to-class="opacity-0"
    >
        <div
            v-if="isLoading"
            class="fixed inset-0 z-[9999] flex items-center justify-center bg-slate-900/25 backdrop-blur-[2px] p-4"
            role="status"
            aria-live="polite"
            aria-label="Memuat data"
        >
            <div class="bg-white rounded-3xl shadow-2xl border border-slate-100 w-full max-w-sm px-8 py-9 flex flex-col items-center text-center">
                <!-- Ilustrasi Keranjang Sayur & Sembako Mengambang -->
                <div class="relative flex flex-col items-center justify-center mb-5 h-28 w-36">
                    <!-- Sparkle kiri bawah -->
                    <svg class="absolute left-2 bottom-7 w-4 h-4 text-emerald-300 animate-pulse" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" d="M12 4v16M4 12h16" />
                    </svg>
                    <!-- Titik kanan -->
                    <span class="absolute right-3 top-11 w-2 h-2 rounded-full bg-emerald-200 animate-pulse"></span>
                    <!-- Garis aksen kanan atas -->
                    <svg class="absolute right-5 top-1 w-6 h-6 text-emerald-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                        <path d="M6 12L10 6M13 15L19 10" />
                    </svg>

                    <!-- Keranjang -->
                    <div class="dp-basket-float">
                        <svg class="w-24 h-24 text-emerald-500" viewBox="0 0 120 120" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <!-- Daun sayur kiri -->
                            <path d="M36 52C26 50 22 41 28 34C32 29 40 31 44 37C46 40 46 46 44 51" fill="#D1FAE5" stroke="#059669" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" />
                            <path d="M33 41C36 44 39 46 41 50" stroke="#059669" stroke-width="2" stroke-linecap="round" />
                            <!-- Wortel tengah -->
                            <path d="M54 31C56 31 60 35 61 48L51 49C50 36 52 31 54 31Z" fill="#ECFDF5" stroke="#059669" stroke-width="2.6" stroke-linejoin="round" />
                            <path d="M54 31L51 22M54 31L56 20M55 31L60 23" stroke="#059669" stroke-width="2.4" stroke-linecap="round" />
                            <path d="M52 39H57M53 44H56" stroke="#059669" stroke-width="1.8" stroke-linecap="round" />
                            <!-- Roti kanan -->
                            <path d="M69 47C73 35 84 31 90 36C95 40 93 49 85 52" fill="#ECFDF5" stroke="#059669" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" />
                            <path d="M77 38L81 43M83 36L86 41" stroke="#059669" stroke-width="2" stroke-linecap="round" />
                            <!-- Badan keranjang -->
                            <g transform="rotate(-10 60 66)">
                                <path d="M24 56H96L89 92C88 96 84 99 80 99H40C36 99 32 96 31 92L24 56Z" fill="#ECFDF5" stroke="#059669" stroke-width="3" stroke-linejoin="round" />
                                <rect x="20" y="50" width="80" height="10" rx="5" fill="#FFFFFF" stroke="#059669" stroke-width="3" />
                                <!-- Lubang keranjang -->
                                <rect x="36" y="68" width="5" height="22" rx="2.5" fill="#FFFFFF" stroke="#059669" stroke-width="2.2" />
                                <rect x="47" y="68" width="5" height="22" rx="2.5" fill="#FFFFFF" stroke="#059669" stroke-width="2.2" />
                                <rect x="58" y="68" width="5" height="22" rx="2.5" fill="#FFFFFF" stroke="#059669" stroke-width="2.2" />
                                <rect x="69" y="68" width="5" height="22" rx="2.5" fill="#FFFFFF" stroke="#059669" stroke-width="2.2" />
                                <rect x="80" y="68" width="5" height="22" rx="2.5" fill="#FFFFFF" stroke="#059669" stroke-width="2.2" />
                                <!-- Pegangan -->
                                <path d="M58 55L71 29" stroke="#059669" stroke-width="6.5" stroke-linecap="round" />
                                <path d="M58 55L71 29" stroke="#FFFFFF" stroke-width="2.6" stroke-linecap="round" />
                            </g>
                        </svg>
                    </div>

                    <!-- Bayangan elips -->
                    <div class="dp-basket-shadow w-20 h-2.5 rounded-full bg-slate-200/90 mt-1"></div>
                </div>

                <!-- Teks -->
                <h3 class="text-base font-bold text-slate-800 tracking-tight">
                    Menyiapkan pesanan &amp; data...
                </h3>
                <p class="text-xs text-slate-500 mt-1.5">
                    Mohon tunggu sebentar
                </p>

                <!-- Progress Bar Animasi -->
                <div class="w-full h-1.5 bg-emerald-100 rounded-full overflow-hidden mt-6 relative">
                    <div class="dp-progress-bar h-full rounded-full bg-gradient-to-r from-emerald-600 via-emerald-400 to-emerald-600"></div>
                </div>
            </div>
        </div>
    </Transition>
</template>

<style scoped>
.dp-basket-float {
    animation: dpFloat 1.8s ease-in-out infinite;
}

.dp-basket-shadow {
    animation: dpShadow 1.8s ease-in-out infinite;
}

.dp-progress-bar {
    width: 45%;
    position: absolute;
    left: -45%;
    animation: dpProgress 1.35s ease-in-out infinite;
}

@keyframes dpFloat {
    0%, 100% {
        transform: translateY(0px) rotate(0deg);
    }
    50% {
        transform: translateY(-9px) rotate(2deg);
    }
}

@keyframes dpShadow {
    0%, 100% {
        transform: scaleX(1);
        opacity: 0.9;
    }
    50% {
        transform: scaleX(0.72);
        opacity: 0.45;
    }
}

@keyframes dpProgress {
    0% {
        left: -45%;
        width: 35%;
    }
    50% {
        left: 30%;
        width: 50%;
    }
    100% {
        left: 105%;
        width: 35%;
    }
}
</style>
