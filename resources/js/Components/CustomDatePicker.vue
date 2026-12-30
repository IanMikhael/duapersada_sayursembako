<script setup>
import { computed, ref } from 'vue';

const props = defineProps({
    modelValue: { type: String, default: '' },
    placeholder: { type: String, default: 'Semua Tanggal' },
    label: { type: String, default: 'Pilih Tanggal' },
});

const emit = defineEmits(['update:modelValue']);
const isOpen = ref(false);

const pad = (n) => String(n).padStart(2, '0');

const monthNames = [
    'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
];
const dayLabels = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];

const formattedDisplay = computed(() => {
    if (!props.modelValue) return props.placeholder;
    const [y, m, d] = props.modelValue.split('-').map(Number);
    if (!y || !m || !d) return props.placeholder;
    return `${pad(d)} ${monthNames[m - 1].slice(0, 3)} ${y}`;
});

const now = new Date();
const viewYear = ref(now.getFullYear());
const viewMonth = ref(now.getMonth());
const selectedYear = ref(null);
const selectedMonth = ref(null);
const selectedDay = ref(null);

const years = computed(() => {
    const ny = new Date().getFullYear();
    const list = [];
    for (let y = ny - 5; y <= ny + 5; y++) list.push(y);
    return list;
});

const calendarDays = computed(() => {
    const firstDay = new Date(viewYear.value, viewMonth.value, 1).getDay();
    const daysInMonth = new Date(viewYear.value, viewMonth.value + 1, 0).getDate();
    const cells = [];
    for (let i = 0; i < firstDay; i++) cells.push(null);
    for (let d = 1; d <= daysInMonth; d++) cells.push(d);
    return cells;
});

const isToday = (day) => {
    if (!day) return false;
    const t = new Date();
    return t.getFullYear() === viewYear.value && t.getMonth() === viewMonth.value && t.getDate() === day;
};

const isSelected = (day) => {
    if (!day) return false;
    return selectedYear.value === viewYear.value && selectedMonth.value === viewMonth.value && selectedDay.value === day;
};

const open = () => {
    if (props.modelValue) {
        const [y, m, d] = props.modelValue.split('-').map(Number);
        if (y && m && d) {
            viewYear.value = y;
            viewMonth.value = m - 1;
            selectedYear.value = y;
            selectedMonth.value = m - 1;
            selectedDay.value = d;
        }
    } else {
        const t = new Date();
        viewYear.value = t.getFullYear();
        viewMonth.value = t.getMonth();
        selectedYear.value = t.getFullYear();
        selectedMonth.value = t.getMonth();
        selectedDay.value = t.getDate();
    }
    isOpen.value = true;
};

const prevMonth = () => {
    if (viewMonth.value === 0) {
        viewMonth.value = 11;
        viewYear.value--;
    } else {
        viewMonth.value--;
    }
};

const nextMonth = () => {
    if (viewMonth.value === 11) {
        viewMonth.value = 0;
        viewYear.value++;
    } else {
        viewMonth.value++;
    }
};

const selectDay = (day) => {
    if (!day) return;
    selectedYear.value = viewYear.value;
    selectedMonth.value = viewMonth.value;
    selectedDay.value = day;
};

const clearDate = () => {
    emit('update:modelValue', '');
    isOpen.value = false;
};

const setToday = () => {
    const t = new Date();
    emit('update:modelValue', `${t.getFullYear()}-${pad(t.getMonth() + 1)}-${pad(t.getDate())}`);
    isOpen.value = false;
};

const apply = () => {
    if (!selectedYear.value || selectedMonth.value === null || !selectedDay.value) return;
    emit('update:modelValue', `${selectedYear.value}-${pad(selectedMonth.value + 1)}-${pad(selectedDay.value)}`);
    isOpen.value = false;
};
</script>

<template>
    <div>
        <button
            type="button"
            @click="open"
            class="w-full flex items-center justify-between gap-2 px-3.5 py-2 rounded-xl border border-slate-300 bg-white hover:border-emerald-500 text-sm transition text-left"
            :class="modelValue ? 'text-slate-900 font-medium' : 'text-slate-500'"
        >
            <span class="truncate">{{ formattedDisplay }}</span>
            <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
            </svg>
        </button>

        <div
            v-if="isOpen"
            class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-[2px] flex items-center justify-center p-3 sm:p-4 overflow-y-auto"
            @click.self="isOpen = false"
        >
            <div class="w-full max-w-sm bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden">
                <div class="px-5 py-4 bg-emerald-600 text-white flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold">{{ label }}</h3>
                        <p class="text-[11px] text-emerald-100 mt-0.5">
                            {{ selectedDay }} {{ monthNames[selectedMonth] }} {{ selectedYear }}
                        </p>
                    </div>
                    <button type="button" @click="isOpen = false" class="w-8 h-8 rounded-full bg-white/15 hover:bg-white/25 flex items-center justify-center text-xs font-bold">✕</button>
                </div>

                <div class="p-4 space-y-4">
                    <div class="flex items-center justify-between gap-2">
                        <button type="button" @click="prevMonth" class="w-8 h-8 rounded-lg border border-slate-200 hover:bg-slate-100 text-slate-700 font-bold flex items-center justify-center">‹</button>
                        <div class="flex items-center gap-1.5">
                            <select v-model="viewMonth" class="py-1 pl-2 pr-7 rounded-lg border-slate-200 text-xs font-bold text-slate-800 focus:border-emerald-500 focus:ring-emerald-500">
                                <option v-for="(m, idx) in monthNames" :key="m" :value="idx">{{ m }}</option>
                            </select>
                            <select v-model="viewYear" class="py-1 pl-2 pr-7 rounded-lg border-slate-200 text-xs font-bold text-slate-800 focus:border-emerald-500 focus:ring-emerald-500">
                                <option v-for="y in years" :key="y" :value="y">{{ y }}</option>
                            </select>
                        </div>
                        <button type="button" @click="nextMonth" class="w-8 h-8 rounded-lg border border-slate-200 hover:bg-slate-100 text-slate-700 font-bold flex items-center justify-center">›</button>
                    </div>

                    <div class="grid grid-cols-7 gap-1 text-center">
                        <div v-for="d in dayLabels" :key="d" class="text-[11px] font-bold text-slate-400 py-1">{{ d }}</div>
                        <button
                            v-for="(day, idx) in calendarDays"
                            :key="idx"
                            type="button"
                            :disabled="!day"
                            @click="selectDay(day)"
                            class="h-9 w-full rounded-xl text-xs font-semibold flex items-center justify-center transition"
                            :class="[
                                !day ? 'invisible' : '',
                                isSelected(day)
                                    ? 'bg-emerald-600 text-white font-extrabold shadow-sm'
                                    : isToday(day)
                                    ? 'bg-emerald-50 text-emerald-700 border border-emerald-200 font-bold'
                                    : 'text-slate-700 hover:bg-slate-100',
                            ]"
                        >
                            {{ day }}
                        </button>
                    </div>

                    <div class="flex items-center justify-between border-t border-slate-100 pt-3">
                        <button type="button" @click="clearDate" class="text-xs font-bold text-rose-600 hover:underline">Hapus Filter</button>
                        <button type="button" @click="setToday" class="text-xs font-bold text-emerald-600 hover:underline">Hari Ini</button>
                    </div>

                    <div class="flex gap-2">
                        <button type="button" @click="isOpen = false" class="flex-1 py-2.5 rounded-xl border border-slate-300 text-xs font-bold text-slate-700 hover:bg-slate-50">Batal</button>
                        <button type="button" @click="apply" class="flex-1 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm">Terapkan</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
