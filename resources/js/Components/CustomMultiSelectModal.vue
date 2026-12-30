<script setup>
import { computed, ref } from 'vue';

const props = defineProps({
    modelValue: { type: Array, default: () => [] },
    options: { type: Array, default: () => [] }, // [{ value, label, sublabel, badge }]
    placeholder: { type: String, default: 'Semua' },
    title: { type: String, default: 'Pilih Item' },
    searchPlaceholder: { type: String, default: 'Ketik untuk mencari...' },
    showSearch: { type: Boolean, default: true },
});

const emit = defineEmits(['update:modelValue']);
const isOpen = ref(false);
const search = ref('');
const tempSelected = ref([]);

const displayText = computed(() => {
    const count = props.modelValue?.length || 0;
    if (count === 0) return props.placeholder;
    if (count === 1) {
        const found = props.options.find((o) => String(o.value) === String(props.modelValue[0]));
        return found ? found.label : '1 dipilih';
    }
    return `${count} dipilih`;
});

const filteredOptions = computed(() => {
    const q = search.value.trim().toLowerCase();
    if (!q) return props.options;
    return props.options.filter(
        (o) =>
            (o.label || '').toLowerCase().includes(q) ||
            (o.sublabel || '').toLowerCase().includes(q)
    );
});

const isChecked = (val) => tempSelected.value.some((v) => String(v) === String(val));

const toggleItem = (val) => {
    const idx = tempSelected.value.findIndex((v) => String(v) === String(val));
    if (idx > -1) {
        tempSelected.value.splice(idx, 1);
    } else {
        tempSelected.value.push(val);
    }
};

const selectAll = () => {
    tempSelected.value = props.options.map((o) => o.value);
};

const clearTemp = () => {
    tempSelected.value = [];
};

const open = () => {
    tempSelected.value = [...(props.modelValue || [])];
    search.value = '';
    isOpen.value = true;
};

const apply = () => {
    emit('update:modelValue', [...tempSelected.value]);
    isOpen.value = false;
};
</script>

<template>
    <div>
        <!-- Trigger Button -->
        <button
            type="button"
            @click="open"
            class="w-full flex items-center justify-between gap-2 px-3.5 py-2 rounded-xl border bg-white hover:border-emerald-500 text-sm transition text-left"
            :class="modelValue.length > 0 ? 'border-emerald-500 text-emerald-800 font-semibold bg-emerald-50/40' : 'border-slate-300 text-slate-700'"
        >
            <span class="truncate">{{ displayText }}</span>
            <div class="flex items-center gap-1.5 shrink-0">
                <span
                    v-if="modelValue.length > 0"
                    class="inline-flex items-center justify-center min-w-[1.25rem] h-5 px-1.5 rounded-full bg-emerald-600 text-white text-[11px] font-bold"
                >
                    {{ modelValue.length }}
                </span>
                <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                </svg>
            </div>
        </button>

        <!-- Modal Tepat di Tengah Layar -->
        <div
            v-if="isOpen"
            class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-[2px] flex items-center justify-center p-3 sm:p-4 overflow-y-auto"
            @click.self="isOpen = false"
        >
            <div class="w-full max-w-md max-h-[85vh] bg-white rounded-2xl shadow-2xl border border-slate-200 flex flex-col overflow-hidden">
                <!-- Header -->
                <div class="px-5 py-4 bg-emerald-600 text-white flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold">{{ title }}</h3>
                        <p class="text-[11px] text-emerald-100 mt-0.5">
                            {{ tempSelected.length > 0 ? `${tempSelected.length} item dicentang` : 'Bisa pilih lebih dari satu' }}
                        </p>
                    </div>
                    <button
                        type="button"
                        @click="isOpen = false"
                        class="w-8 h-8 rounded-full bg-white/15 hover:bg-white/25 flex items-center justify-center text-xs font-bold"
                    >
                        ✕
                    </button>
                </div>

                <!-- Search (opsional) -->
                <div v-if="showSearch" class="p-3 border-b border-slate-100">
                    <input
                        v-model="search"
                        type="text"
                        :placeholder="searchPlaceholder"
                        class="w-full px-3.5 py-2 rounded-xl border border-slate-300 bg-slate-50 focus:bg-white text-sm focus:border-emerald-500 focus:ring-emerald-500"
                    />
                </div>

                <!-- Aksi Cepat -->
                <div class="px-4 py-2 bg-slate-50 border-b border-slate-100 flex items-center justify-between text-xs">
                    <button type="button" @click="selectAll" class="font-bold text-emerald-600 hover:underline">
                        Pilih Semua
                    </button>
                    <button type="button" @click="clearTemp" class="font-bold text-rose-600 hover:underline">
                        Kosongkan
                    </button>
                </div>

                <!-- Daftar Checkbox -->
                <div class="flex-1 overflow-y-auto p-2 space-y-1">
                    <label
                        v-for="opt in filteredOptions"
                        :key="opt.value"
                        class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl cursor-pointer transition border"
                        :class="isChecked(opt.value) ? 'bg-emerald-50 border-emerald-200' : 'hover:bg-slate-50 border-transparent'"
                    >
                        <input
                            type="checkbox"
                            :checked="isChecked(opt.value)"
                            @change="toggleItem(opt.value)"
                            class="w-4 h-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                        />
                        <div class="min-w-0 flex-1">
                            <div class="text-sm font-semibold text-slate-800 truncate">{{ opt.label }}</div>
                            <div v-if="opt.sublabel" class="text-xs text-slate-500 truncate">{{ opt.sublabel }}</div>
                        </div>
                        <span v-if="opt.badge" class="text-xs font-bold text-emerald-700 bg-emerald-100/70 px-2 py-0.5 rounded-lg shrink-0">
                            {{ opt.badge }}
                        </span>
                    </label>

                    <div v-if="!filteredOptions.length" class="py-8 text-center text-xs text-slate-400">
                        Tidak ada data yang cocok dengan "{{ search }}".
                    </div>
                </div>

                <!-- Footer Tombol -->
                <div class="p-3.5 border-t border-slate-100 flex gap-2 bg-white">
                    <button
                        type="button"
                        @click="isOpen = false"
                        class="flex-1 py-2.5 rounded-xl border border-slate-300 text-xs font-bold text-slate-700 hover:bg-slate-50"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        @click="apply"
                        class="flex-1 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm"
                    >
                        Terapkan ({{ tempSelected.length }})
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
