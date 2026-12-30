<script setup>
import { computed, ref , onMounted, onUnmounted } from 'vue';

const emit = defineEmits(['update:modelValue']);
const props = defineProps({
  liveNow: { type: Boolean, default: true },
    modelValue: { type: String, default: '' },
    label: { type: String, default: 'Tanggal & Jam Transaksi' },
});


const formatNowLocal = () => {
  const now = new Date();
  const pad = (n) => String(n).padStart(2, '0');
  return `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}T${pad(now.getHours())}:${pad(now.getMinutes())}`;
};
const isManualTime = ref(false);
let liveTimer = null;

const setToNow = () => {
  isManualTime.value = false;
  emit('update:modelValue', formatNowLocal());
};

const isOpen = ref(false);

const pad = (n) => String(n).padStart(2, '0');

const parseValue = (val) => {
    const d = val ? new Date(val) : new Date();
    return isNaN(d.getTime()) ? new Date() : d;
};

const formattedDisplay = computed(() => {
    const d = parseValue(props.modelValue);
    return (
        d.toLocaleString('id-ID', {
            day: '2-digit',
            month: 'short',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
        }) + ' WIB'
    );
});

const monthNames = [
    'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
];
const dayLabels = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];

const viewYear = ref(new Date().getFullYear());
const viewMonth = ref(new Date().getMonth());
const selectedYear = ref(new Date().getFullYear());
const selectedMonth = ref(new Date().getMonth());
const selectedDay = ref(new Date().getDate());
const hourPart = ref('00');
const minutePart = ref('00');

const years = computed(() => {
    const nowY = new Date().getFullYear();
    const list = [];
    for (let y = nowY - 5; y <= nowY + 5; y++) list.push(y);
    return list;
});

const hours = Array.from({ length: 24 }, (_, i) => pad(i));
const minutes = Array.from({ length: 60 }, (_, i) => pad(i));

const calendarDays = computed(() => {
    const firstDayOfMonth = new Date(viewYear.value, viewMonth.value, 1).getDay();
    const daysInMonth = new Date(viewYear.value, viewMonth.value + 1, 0).getDate();
    const cells = [];

    for (let i = 0; i < firstDayOfMonth; i++) cells.push(null);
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
    const d = parseValue(props.modelValue);
    viewYear.value = d.getFullYear();
    viewMonth.value = d.getMonth();
    selectedYear.value = d.getFullYear();
    selectedMonth.value = d.getMonth();
    selectedDay.value = d.getDate();
    hourPart.value = pad(d.getHours());
    minutePart.value = pad(d.getMinutes());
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

const setNow = () => {
    const t = new Date();
    viewYear.value = t.getFullYear();
    viewMonth.value = t.getMonth();
    selectedYear.value = t.getFullYear();
    selectedMonth.value = t.getMonth();
    selectedDay.value = t.getDate();
    hourPart.value = pad(t.getHours());
    minutePart.value = pad(t.getMinutes());
};

const apply = () => {
    const dateStr = `${selectedYear.value}-${pad(selectedMonth.value + 1)}-${pad(selectedDay.value)}`;
    emit('update:modelValue', `${dateStr}T${hourPart.value}:${minutePart.value}`);
    isOpen.value = false;
};

onMounted(() => {
  if (!props.liveNow) return;
  emit('update:modelValue', formatNowLocal());
  liveTimer = setInterval(() => {
    if (!props.liveNow || isManualTime.value) return;
    const modalOpen = typeof isOpen !== 'undefined' ? Boolean(isOpen.value) : false;
    if (modalOpen) return;
    emit('update:modelValue', formatNowLocal());
  }, 15000);
});

onUnmounted(() => {
  if (liveTimer) {
    clearInterval(liveTimer);
    liveTimer = null;
  }
});
</script>

<template>
    <div>
        <!-- Trigger Button -->
        <button
            type="button"
            @click="open"
            class="w-full flex items-center justify-between px-4 py-2.5 rounded-xl border border-slate-300 bg-white hover:border-emerald-500 text-sm text-slate-900 font-medium transition shadow-2xs"
        >
            <span>{{ formattedDisplay }}</span>
            <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
            </svg>
        </button>

        <!-- Modal Tepat di Tengah Layar -->
        <div
            v-if="isOpen"
            class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-[2px] flex items-center justify-center p-3 sm:p-4 overflow-y-auto"
            @click.self="isOpen = false"
        >
            <div class="w-full max-w-sm bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden max-h-[92vh] overflow-y-auto">
                <!-- Header -->
                <div class="px-5 py-4 bg-emerald-600 text-white flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold">{{ label }}</h3>
                        <p class="text-[11px] text-emerald-100 mt-0.5">
                            {{ selectedDay }} {{ monthNames[selectedMonth] }} {{ selectedYear }}, {{ hourPart }}:{{ minutePart }} WIB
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

                <!-- Navigasi Bulan & Tahun -->
                <div class="p-4 space-y-4">
                    <div class="flex items-center justify-between gap-2">
                        <button
                            type="button"
                            @click="prevMonth"
                            class="w-8 h-8 rounded-lg border border-slate-200 hover:bg-slate-100 text-slate-700 font-bold flex items-center justify-center"
                        >
                            ‹
                        </button>

                        <div class="flex items-center gap-1.5">
                            <select
                                v-model="viewMonth"
                                class="py-1 pl-2 pr-7 rounded-lg border-slate-200 text-xs font-bold text-slate-800 focus:border-emerald-500 focus:ring-emerald-500"
                            >
                                <option v-for="(m, idx) in monthNames" :key="m" :value="idx">{{ m }}</option>
                            </select>
                            <select
                                v-model="viewYear"
                                class="py-1 pl-2 pr-7 rounded-lg border-slate-200 text-xs font-bold text-slate-800 focus:border-emerald-500 focus:ring-emerald-500"
                            >
                                <option v-for="y in years" :key="y" :value="y">{{ y }}</option>
                            </select>
                        </div>

                        <button
                            type="button"
                            @click="nextMonth"
                            class="w-8 h-8 rounded-lg border border-slate-200 hover:bg-slate-100 text-slate-700 font-bold flex items-center justify-center"
                        >
                            ›
                        </button>
                    </div>

                    <!-- Nama Hari -->
                    <div class="grid grid-cols-7 gap-1 text-center">
                        <div v-for="d in dayLabels" :key="d" class="text-[11px] font-bold text-slate-400 py-1">
                            {{ d }}
                        </div>

                        <!-- Grid Tanggal -->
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

                    <!-- Jam & Menit -->
                    <div class="border-t border-slate-100 pt-3 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-1.5">
                            <select
                                v-model="hourPart"
                                class="py-1.5 pl-2.5 pr-7 rounded-xl border-slate-300 text-sm font-bold text-slate-800 focus:border-emerald-500 focus:ring-emerald-500"
                            >
                                <option v-for="h in hours" :key="h" :value="h">{{ h }}</option>
                            </select>
                            <span class="font-bold text-slate-500">:</span>
                            <select
                                v-model="minutePart"
                                class="py-1.5 pl-2.5 pr-7 rounded-xl border-slate-300 text-sm font-bold text-slate-800 focus:border-emerald-500 focus:ring-emerald-500"
                            >
                                <option v-for="m in minutes" :key="m" :value="m">{{ m }}</option>
                            </select>
                        </div>

                        <button
                            type="button"
                            @click="setNow"
                            class="text-xs font-bold text-emerald-600 hover:text-emerald-700 hover:underline"
                        >
                            Set Sekarang
                        </button>
                    </div>

                    <!-- Tombol Aksi -->
                    <div class="flex gap-2 pt-1">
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
                            Terapkan
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
