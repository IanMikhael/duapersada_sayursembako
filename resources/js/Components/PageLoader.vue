<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import { router } from '@inertiajs/vue3';

const isLoading = ref(false);
let timeoutId = null;

const handleStart = (event) => {
    if (event.detail?.visit?.prefetch) return;
    clearTimeout(timeoutId);
    timeoutId = setTimeout(() => {
        isLoading.value = true;
    }, 100);
};

const handleFinish = () => {
    clearTimeout(timeoutId);
    isLoading.value = false;
};

let removeStartListener;
let removeFinishListener;

onMounted(() => {
    removeStartListener = router.on('start', handleStart);
    removeFinishListener = router.on('finish', handleFinish);
});

onUnmounted(() => {
    if (removeStartListener) removeStartListener();
    if (removeFinishListener) removeFinishListener();
    clearTimeout(timeoutId);
});
</script>

<template>
    <Transition
        enter-active-class="transition duration-150 ease-out"
        enter-from-class="opacity-0"
        enter-to-class="opacity-100"
        leave-active-class="transition duration-150 ease-in"
        leave-from-class="opacity-100"
        leave-to-class="opacity-0"
    >
        <div
            v-if="isLoading"
            class="fixed inset-0 z-[99999] flex items-center justify-center bg-slate-900/45 px-4"
            role="status"
            aria-live="polite"
        >
            <div class="w-full max-w-[260px] rounded-2xl bg-white p-6 text-center shadow-2xl ring-1 ring-slate-200/80">
                <div class="mx-auto mb-4 relative flex h-12 w-12 items-center justify-center">
                    <div class="absolute inset-0 rounded-full border-4 border-emerald-100"></div>
                    <div class="absolute inset-0 animate-spin rounded-full border-4 border-emerald-700 border-t-transparent"></div>
                    <div class="h-3 w-3 rounded-full bg-emerald-700 animate-ping opacity-75"></div>
                </div>
                <p class="text-base font-semibold text-slate-800">Memproses...</p>
                <p class="mt-1 text-xs text-slate-500">Mohon tunggu sebentar</p>
            </div>
        </div>
    </Transition>
</template>
