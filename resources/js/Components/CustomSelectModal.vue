<script setup>
import { computed, ref } from 'vue';

const props = defineProps({
    modelValue: { type: [String, Number, null], default: '' },
    options: { type: Array, default: () => [] },
    placeholder: { type: String, default: '-- Pilih --' },
    title: { type: String, default: 'Pilih Item' },
    searchPlaceholder: { type: String, default: 'Ketik untuk mencari...' },
});

const emit = defineEmits(['update:modelValue', 'change']);
const isOpen = ref(false);
const search = ref('');

const selectedOption = computed(() =>
    props.options.find((o) => String(o.value) === String(props.modelValue))
);

const filteredOptions = computed(() => {
    const q = search.value.trim().toLowerCase();
    if (!q) return props.options;
    return props.options.filter(
        (o) =>
            (o.label || '').toLowerCase().includes(q) ||
            (o.sublabel || '').toLowerCase().includes(q)
    );
});

const selectItem = (opt) => {
    emit('update:modelValue', opt.value);
    emit('change', opt.value);
    isOpen.value = false;
    search.value = '';
};
</script>

<template>
    <div>
        <button
            type="button"
            @click="isOpen = true"
            class="w-full flex items-center justify-between gap-2 px-4 py-2.5 rounded-xl border bg-white text-sm transition text-left shadow-2xs"
            :class="selectedOption ? 'border-slate-300 text-slate-900 font-medium' : 'border-slate-300 text-slate-400'"
        >
            <span class="truncate">
                {{ selectedOption ? selectedOption.label : placeholder }}
            </span>
            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
            </svg>
        </button>

        <div
            v-if="isOpen"
            class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-[2px] flex items-center justify-center p-3 sm:p-4 overflow-y-auto"
            @click.self="isOpen = false"
        >
            <div class="w-full max-w-md max-h-[85vh] bg-white rounded-2xl shadow-2xl border border-slate-200 flex flex-col overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/70">
                    <h3 class="text-sm font-extrabold text-slate-900">{{ title }}</h3>
                    <button type="button" @click="isOpen = false" class="w-8 h-8 rounded-full hover:bg-slate-200/70 text-slate-500 flex items-center justify-center text-xs font-bold">✕</button>
                </div>

                <div class="p-3 border-b border-slate-100">
                    <input
                        v-model="search"
                        type="text"
                        :placeholder="searchPlaceholder"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-slate-50 focus:bg-white text-sm focus:border-emerald-500 focus:ring-emerald-500"
                    />
                </div>

                <div class="flex-1 overflow-y-auto p-2 space-y-1 pb-safe">
                    <button
                        v-for="opt in filteredOptions"
                        :key="opt.value"
                        type="button"
                        @click="selectItem(opt)"
                        class="w-full flex items-center justify-between gap-3 px-3.5 py-3 rounded-xl text-left transition"
                        :class="
                            String(opt.value) === String(modelValue)
                                ? 'bg-emerald-50 border border-emerald-200 text-emerald-900'
                                : 'hover:bg-slate-50 border border-transparent text-slate-800'
                        "
                    >
                        <div class="min-w-0">
                            <div class="text-sm font-bold truncate">{{ opt.label }}</div>
                            <div v-if="opt.sublabel" class="text-xs text-slate-500 mt-0.5 truncate">{{ opt.sublabel }}</div>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <span v-if="opt.badge" class="text-xs font-bold text-emerald-700 bg-emerald-100/70 px-2 py-0.5 rounded-lg">
                                {{ opt.badge }}
                            </span>
                            <span
                                v-if="String(opt.value) === String(modelValue)"
                                class="w-5 h-5 rounded-full bg-emerald-600 text-white flex items-center justify-center text-[11px] font-bold"
                            >
                                ✓
                            </span>
                        </div>
                    </button>

                    <div v-if="!filteredOptions.length" class="py-10 text-center text-xs text-slate-400">
                        Tidak ada data yang cocok dengan "{{ search }}".
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
