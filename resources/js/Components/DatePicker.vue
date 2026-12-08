<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';

const props = defineProps({
    range: { type: Boolean, default: false },
    modelValue: { type: String, default: '' },
    from: { type: String, default: '' },
    to: { type: String, default: '' },
    placeholder: { type: String, default: '' },
    clearable: { type: Boolean, default: true },
    presets: { type: Boolean, default: true },
    disabled: { type: Boolean, default: false },
});

const emit = defineEmits(['update:modelValue', 'update:from', 'update:to', 'change']);

const MONTHS = [
    'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
];
const SHORT_MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
const WEEKDAYS = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];

const triggerRef = ref(null);
const popoverRef = ref(null);
const isOpen = ref(false);
const viewMode = ref('days'); // 'days' | 'months' | 'years'
const popoverStyle = ref({});

// Parse YYYY-MM-DD safely in local time
const parseDate = (str) => {
    if (!str || typeof str !== 'string') return null;
    const m = str.match(/^(\d{4})-(\d{2})-(\d{2})/);
    if (!m) return null;
    return new Date(Number(m[1]), Number(m[2]) - 1, Number(m[3]));
};

const toIso = (d) => {
    if (!d) return '';
    const y = d.getFullYear();
    const m = String(d.getMonth() + 1).padStart(2, '0');
    const day = String(d.getDate()).padStart(2, '0');
    return `${y}-${m}-${day}`;
};

const formatDisplay = (str) => {
    const d = parseDate(str);
    if (!d) return '';
    return `${String(d.getDate()).padStart(2, '0')} ${SHORT_MONTHS[d.getMonth()]} ${d.getFullYear()}`;
};

const initialDate = computed(() => {
    const src = props.range ? (props.from || props.to) : props.modelValue;
    return parseDate(src) || new Date();
});

const viewMonth = ref(initialDate.value.getMonth());
const viewYear = ref(initialDate.value.getFullYear());
const yearGridStart = ref(Math.floor(initialDate.value.getFullYear() / 12) * 12);

// Range selection state
const pendingStart = ref('');
const hoverDate = ref('');

watch(
    () => [props.modelValue, props.from, props.to],
    () => {
        if (!isOpen.value) {
            const d = initialDate.value;
            viewMonth.value = d.getMonth();
            viewYear.value = d.getFullYear();
        }
    }
);

const displayLabel = computed(() => {
    if (props.range) {
        if (props.from && props.to) return `${formatDisplay(props.from)} – ${formatDisplay(props.to)}`;
        if (props.from) return `${formatDisplay(props.from)} – ...`;
        return props.placeholder || 'Pilih rentang tanggal';
    }
    if (props.modelValue) return formatDisplay(props.modelValue);
    return props.placeholder || 'Pilih tanggal';
});

const hasValue = computed(() => (props.range ? Boolean(props.from || props.to) : Boolean(props.modelValue)));

const todayIso = toIso(new Date());

const calendarDays = computed(() => {
    const year = viewYear.value;
    const month = viewMonth.value;
    const firstDay = new Date(year, month, 1);
    const lastDay = new Date(year, month + 1, 0);
    // Monday = 0 .. Sunday = 6
    const startOffset = (firstDay.getDay() + 6) % 7;
    const cells = [];

    const prevMonthLast = new Date(year, month, 0).getDate();
    for (let i = startOffset - 1; i >= 0; i--) {
        const d = new Date(year, month - 1, prevMonthLast - i);
        cells.push({ date: d, iso: toIso(d), currentMonth: false });
    }
    for (let day = 1; day <= lastDay.getDate(); day++) {
        const d = new Date(year, month, day);
        cells.push({ date: d, iso: toIso(d), currentMonth: true });
    }
    const remaining = 42 - cells.length;
    for (let i = 1; i <= remaining; i++) {
        const d = new Date(year, month + 1, i);
        cells.push({ date: d, iso: toIso(d), currentMonth: false });
    }
    return cells;
});

const yearOptions = computed(() => Array.from({ length: 12 }, (_, i) => yearGridStart.value + i));

const updatePosition = () => {
    if (!triggerRef.value) return;
    const rect = triggerRef.value.getBoundingClientRect();
    const popW = 304;
    const popH = props.range ? 370 : 320;
    const spaceBelow = window.innerHeight - rect.bottom;
    const openUp = spaceBelow < popH && rect.top > popH;

    let left = rect.left;
    if (left + popW > window.innerWidth - 12) {
        left = Math.max(12, window.innerWidth - popW - 12);
    }

    popoverStyle.value = {
        position: 'fixed',
        top: openUp ? `${Math.max(8, rect.top - popH - 6)}px` : `${rect.bottom + 6}px`,
        left: `${left}px`,
        width: `${popW}px`,
        zIndex: 9999,
    };
};

const openPopover = async () => {
    if (props.disabled) return;
    if (isOpen.value) {
        isOpen.value = false;
        return;
    }
    const d = initialDate.value;
    viewMonth.value = d.getMonth();
    viewYear.value = d.getFullYear();
    yearGridStart.value = Math.floor(d.getFullYear() / 12) * 12;
    viewMode.value = 'days';
    pendingStart.value = '';
    hoverDate.value = '';
    isOpen.value = true;
    await nextTick();
    updatePosition();
};

const closePopover = () => {
    isOpen.value = false;
    pendingStart.value = '';
    hoverDate.value = '';
};

const prevStep = () => {
    if (viewMode.value === 'years') {
        yearGridStart.value -= 12;
        return;
    }
    if (viewMode.value === 'months') {
        viewYear.value--;
        return;
    }
    if (viewMonth.value === 0) {
        viewMonth.value = 11;
        viewYear.value--;
    } else {
        viewMonth.value--;
    }
};

const nextStep = () => {
    if (viewMode.value === 'years') {
        yearGridStart.value += 12;
        return;
    }
    if (viewMode.value === 'months') {
        viewYear.value++;
        return;
    }
    if (viewMonth.value === 11) {
        viewMonth.value = 0;
        viewYear.value++;
    } else {
        viewMonth.value++;
    }
};

const selectMonth = (mIdx) => {
    viewMonth.value = mIdx;
    viewMode.value = 'days';
};

const selectYear = (y) => {
    viewYear.value = y;
    viewMode.value = 'months';
};

const applyRange = (fromIso, toIsoVal) => {
    emit('update:from', fromIso);
    emit('update:to', toIsoVal);
    emit('change', { from: fromIso, to: toIsoVal });
    closePopover();
};

const selectDay = (cell) => {
    if (!props.range) {
        emit('update:modelValue', cell.iso);
        emit('change', cell.iso);
        closePopover();
        return;
    }

    if (!pendingStart.value) {
        pendingStart.value = cell.iso;
        hoverDate.value = cell.iso;
    } else {
        let a = pendingStart.value;
        let b = cell.iso;
        if (a > b) [a, b] = [b, a];
        applyRange(a, b);
    }
};

const applyViewedMonth = () => {
    const start = toIso(new Date(viewYear.value, viewMonth.value, 1));
    const end = toIso(new Date(viewYear.value, viewMonth.value + 1, 0));
    applyRange(start, end);
};

const applyPreset = (type) => {
    const now = new Date();
    const today = toIso(now);
    if (type === 'today') {
        if (props.range) applyRange(today, today);
        else {
            emit('update:modelValue', today);
            emit('change', today);
            closePopover();
        }
    } else if (type === '7d') {
        const d = new Date(now);
        d.setDate(d.getDate() - 6);
        applyRange(toIso(d), today);
    } else if (type === 'month') {
        applyRange(toIso(new Date(now.getFullYear(), now.getMonth(), 1)), today);
    } else if (type === 'last_month') {
        applyRange(
            toIso(new Date(now.getFullYear(), now.getMonth() - 1, 1)),
            toIso(new Date(now.getFullYear(), now.getMonth(), 0))
        );
    } else if (type === 'year') {
        applyRange(toIso(new Date(now.getFullYear(), 0, 1)), today);
    }
};

const clearValue = (e) => {
    e?.stopPropagation();
    if (props.range) {
        emit('update:from', '');
        emit('update:to', '');
        emit('change', { from: '', to: '' });
    } else {
        emit('update:modelValue', '');
        emit('change', '');
    }
    closePopover();
};

const activeRange = computed(() => {
    if (!props.range) return { start: props.modelValue, end: props.modelValue };
    if (pendingStart.value) {
        const a = pendingStart.value;
        const b = hoverDate.value || pendingStart.value;
        return a <= b ? { start: a, end: b } : { start: b, end: a };
    }
    return { start: props.from, end: props.to };
});

const isEndpoint = (iso) => {
    const { start, end } = activeRange.value;
    return (start && iso === start) || (end && iso === end);
};

const isInRange = (iso) => {
    if (!props.range) return false;
    const { start, end } = activeRange.value;
    return Boolean(start && end && iso > start && iso < end);
};

const handleClickOutside = (e) => {
    if (!isOpen.value) return;
    if (triggerRef.value?.contains(e.target) || popoverRef.value?.contains(e.target)) return;
    closePopover();
};

const handleKeydown = (e) => {
    if (e.key === 'Escape' && isOpen.value) closePopover();
};

onMounted(() => {
    document.addEventListener('mousedown', handleClickOutside);
    document.addEventListener('keydown', handleKeydown);
    window.addEventListener('resize', updatePosition);
});

onBeforeUnmount(() => {
    document.removeEventListener('mousedown', handleClickOutside);
    document.removeEventListener('keydown', handleKeydown);
    window.removeEventListener('resize', updatePosition);
});
</script>

<template>
    <div class="relative inline-block w-full">
        <button
            ref="triggerRef"
            type="button"
            :disabled="disabled"
            class="w-full flex items-center justify-between gap-2 rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-3 py-2 text-sm text-left transition-colors focus:outline-none focus:border-[#435ebe] focus:ring-2 focus:ring-[#435ebe]/20 disabled:opacity-60"
            :class="hasValue ? 'text-gray-900 dark:text-white' : 'text-gray-400 dark:text-gray-500'"
            @click="openPopover"
        >
            <span class="flex items-center gap-2 truncate">
                <svg class="w-4 h-4 text-gray-400 dark:text-gray-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
                <span class="truncate">{{ displayLabel }}</span>
            </span>
            <span v-if="clearable && hasValue" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 px-0.5 leading-none" title="Hapus" @click="clearValue">
                ×
            </span>
        </button>

        <Teleport to="body">
            <div
                v-if="isOpen"
                ref="popoverRef"
                :style="popoverStyle"
                class="bg-white dark:bg-gray-900 rounded-xl shadow-xl border border-gray-200 dark:border-gray-800 p-3 select-none"
            >
                <!-- Calendar Header -->
                <div class="flex items-center justify-between gap-1 mb-2.5">
                    <button
                        type="button"
                        class="p-1.5 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-800 text-gray-600 dark:text-gray-300"
                        @click="prevStep"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                        </svg>
                    </button>

                    <div class="flex items-center gap-1">
                        <button
                            type="button"
                            class="px-2 py-1 rounded-md text-xs font-bold hover:bg-indigo-50 dark:hover:bg-indigo-950/50 text-gray-800 dark:text-gray-100 transition-colors"
                            :class="viewMode === 'months' ? 'bg-indigo-50 text-[#435ebe] dark:bg-indigo-950/60 dark:text-indigo-300' : ''"
                            @click="viewMode = viewMode === 'months' ? 'days' : 'months'"
                        >
                            {{ MONTHS[viewMonth] }} ▾
                        </button>
                        <button
                            type="button"
                            class="px-2 py-1 rounded-md text-xs font-bold hover:bg-indigo-50 dark:hover:bg-indigo-950/50 text-gray-800 dark:text-gray-100 transition-colors"
                            :class="viewMode === 'years' ? 'bg-indigo-50 text-[#435ebe] dark:bg-indigo-950/60 dark:text-indigo-300' : ''"
                            @click="viewMode = viewMode === 'years' ? 'days' : 'years'"
                        >
                            {{ viewYear }} ▾
                        </button>
                    </div>

                    <button
                        type="button"
                        class="p-1.5 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-800 text-gray-600 dark:text-gray-300"
                        @click="nextStep"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                        </svg>
                    </button>
                </div>

                <!-- Days View -->
                <div v-if="viewMode === 'days'">
                    <div class="grid grid-cols-7 text-center text-[11px] font-semibold text-gray-400 dark:text-gray-500 mb-1">
                        <span v-for="d in WEEKDAYS" :key="d" class="py-1">{{ d }}</span>
                    </div>
                    <div class="grid grid-cols-7 gap-y-0.5 text-xs">
                        <button
                            v-for="cell in calendarDays"
                            :key="cell.iso"
                            type="button"
                            class="h-8 w-full flex items-center justify-center rounded-lg transition-colors"
                            :class="[
                                isEndpoint(cell.iso)
                                    ? 'bg-[#435ebe] text-white font-bold'
                                    : isInRange(cell.iso)
                                      ? 'bg-[#435ebe]/15 text-[#435ebe] dark:bg-indigo-500/20 dark:text-indigo-300 font-medium rounded-none'
                                      : cell.currentMonth
                                        ? 'text-gray-800 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-800'
                                        : 'text-gray-300 dark:text-gray-600 hover:bg-gray-50 dark:hover:bg-gray-800/40',
                                cell.iso === todayIso && !isEndpoint(cell.iso) ? 'ring-1 ring-[#435ebe]' : '',
                            ]"
                            @mouseenter="pendingStart ? (hoverDate = cell.iso) : null"
                            @click="selectDay(cell)"
                        >
                            {{ cell.date.getDate() }}
                        </button>
                    </div>
                </div>

                <!-- Months View -->
                <div v-else-if="viewMode === 'months'" class="grid grid-cols-3 gap-1.5 py-1">
                    <button
                        v-for="(mName, idx) in SHORT_MONTHS"
                        :key="mName"
                        type="button"
                        class="py-2 rounded-lg text-xs font-medium transition-colors"
                        :class="idx === viewMonth ? 'bg-[#435ebe] text-white font-bold' : 'text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-800'"
                        @click="selectMonth(idx)"
                    >
                        {{ mName }}
                    </button>
                </div>

                <!-- Years View -->
                <div v-else class="grid grid-cols-3 gap-1.5 py-1">
                    <button
                        v-for="y in yearOptions"
                        :key="y"
                        type="button"
                        class="py-2 rounded-lg text-xs font-medium transition-colors"
                        :class="y === viewYear ? 'bg-[#435ebe] text-white font-bold' : 'text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-800'"
                        @click="selectYear(y)"
                    >
                        {{ y }}
                    </button>
                </div>

                <!-- Footer Presets -->
                <div v-if="range && presets" class="mt-2.5 pt-2.5 border-t border-gray-100 dark:border-gray-800 flex flex-wrap gap-1.5">
                    <button type="button" class="px-2 py-1 rounded-md text-[11px] font-medium bg-gray-100 dark:bg-gray-800 hover:bg-[#435ebe] hover:text-white transition-colors" @click="applyPreset('today')">Hari Ini</button>
                    <button type="button" class="px-2 py-1 rounded-md text-[11px] font-medium bg-gray-100 dark:bg-gray-800 hover:bg-[#435ebe] hover:text-white transition-colors" @click="applyPreset('7d')">7 Hari</button>
                    <button type="button" class="px-2 py-1 rounded-md text-[11px] font-medium bg-gray-100 dark:bg-gray-800 hover:bg-[#435ebe] hover:text-white transition-colors" @click="applyPreset('month')">Bulan Ini</button>
                    <button type="button" class="px-2 py-1 rounded-md text-[11px] font-medium bg-gray-100 dark:bg-gray-800 hover:bg-[#435ebe] hover:text-white transition-colors" @click="applyPreset('last_month')">Bulan Lalu</button>
                    <button type="button" class="px-2 py-1 rounded-md text-[11px] font-medium bg-indigo-50 dark:bg-indigo-950/60 text-[#435ebe] dark:text-indigo-300 hover:bg-[#435ebe] hover:text-white transition-colors" @click="applyViewedMonth">
                        Full {{ SHORT_MONTHS[viewMonth] }} {{ viewYear }}
                    </button>
                    <button type="button" class="px-2 py-1 rounded-md text-[11px] font-medium bg-gray-100 dark:bg-gray-800 hover:bg-[#435ebe] hover:text-white transition-colors" @click="applyPreset('year')">Tahun Ini</button>
                </div>

                <div v-else-if="!range" class="mt-2.5 pt-2 border-t border-gray-100 dark:border-gray-800 flex justify-between items-center text-[11px]">
                    <button type="button" class="text-[#435ebe] dark:text-indigo-400 font-semibold hover:underline" @click="applyPreset('today')">Hari Ini</button>
                    <button v-if="clearable && hasValue" type="button" class="text-gray-500 hover:text-rose-600" @click="clearValue">Hapus</button>
                </div>
            </div>
        </Teleport>
    </div>
</template>
