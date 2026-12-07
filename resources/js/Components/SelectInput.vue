<script setup>
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';

const props = defineProps({
    modelValue: {
        type: [String, Number, Boolean, null],
        default: '',
    },
    options: {
        type: Array,
        default: () => [],
    },
    optionValue: {
        type: String,
        default: 'value',
    },
    optionLabel: {
        type: String,
        default: 'label',
    },
    placeholder: {
        type: String,
        default: 'Pilih...',
    },
    searchable: {
        type: Boolean,
        default: null,
    },
    searchPlaceholder: {
        type: String,
        default: 'Cari opsi...',
    },
    size: {
        type: String,
        default: 'md', // xs | sm | md
    },
    disabled: {
        type: Boolean,
        default: false,
    },
    required: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['update:modelValue', 'change']);

const isOpen = ref(false);
const query = ref('');
const highlightedIndex = ref(-1);
const triggerRef = ref(null);
const dropdownRef = ref(null);
const searchInputRef = ref(null);
const dropdownStyle = ref({});

const normalizedOptions = computed(() =>
    props.options.map((opt) => {
        if (opt !== null && typeof opt === 'object') {
            return {
                value: opt[props.optionValue],
                label: String(opt[props.optionLabel] ?? ''),
                disabled: Boolean(opt.disabled),
            };
        }
        return {
            value: opt,
            label: String(opt),
            disabled: false,
        };
    })
);

const isSearchable = computed(() =>
    props.searchable !== null ? props.searchable : normalizedOptions.value.length > 7
);

const filteredOptions = computed(() => {
    const q = query.value.trim().toLowerCase();
    if (!q) return normalizedOptions.value;
    return normalizedOptions.value.filter((opt) => opt.label.toLowerCase().includes(q));
});

const selectedOption = computed(() =>
    normalizedOptions.value.find((opt) => String(opt.value ?? '') === String(props.modelValue ?? '')) || null
);

const sizeClasses = computed(() => ({
    xs: 'px-2.5 py-1.5 text-xs rounded-lg',
    sm: 'px-3 py-1.5 text-xs rounded-lg',
    md: 'px-3 py-2 text-sm rounded-lg',
}[props.size] || 'px-3 py-2 text-sm rounded-lg'));

const updatePosition = () => {
    if (!triggerRef.value) return;
    const rect = triggerRef.value.getBoundingClientRect();
    const spaceBelow = window.innerHeight - rect.bottom;
    const maxH = 260;
    const openUp = spaceBelow < maxH && rect.top > spaceBelow;

    dropdownStyle.value = {
        position: 'fixed',
        left: `${rect.left}px`,
        width: `${Math.max(rect.width, 160)}px`,
        zIndex: 9999,
        ...(openUp
            ? { bottom: `${window.innerHeight - rect.top + 4}px` }
            : { top: `${rect.bottom + 4}px` }),
    };
};

const open = async () => {
    if (props.disabled) return;
    isOpen.value = true;
    query.value = '';
    const idx = filteredOptions.value.findIndex((o) => String(o.value ?? '') === String(props.modelValue ?? ''));
    highlightedIndex.value = idx >= 0 ? idx : 0;
    await nextTick();
    updatePosition();
    if (isSearchable.value && searchInputRef.value) {
        searchInputRef.value.focus();
    }
};

const close = () => {
    isOpen.value = false;
    query.value = '';
};

const toggle = () => {
    if (isOpen.value) {
        close();
    } else {
        open();
    }
};

const selectOption = (opt) => {
    if (opt.disabled) return;
    emit('update:modelValue', opt.value);
    emit('change', opt.value);
    close();
};

const onKeydown = (e) => {
    if (!isOpen.value) {
        if (e.key === 'Enter' || e.key === ' ' || e.key === 'ArrowDown') {
            e.preventDefault();
            open();
        }
        return;
    }

    if (e.key === 'Escape') {
        e.preventDefault();
        close();
        triggerRef.value?.focus();
    } else if (e.key === 'ArrowDown') {
        e.preventDefault();
        if (filteredOptions.value.length) {
            highlightedIndex.value = (highlightedIndex.value + 1) % filteredOptions.value.length;
        }
    } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        if (filteredOptions.value.length) {
            highlightedIndex.value = (highlightedIndex.value - 1 + filteredOptions.value.length) % filteredOptions.value.length;
        }
    } else if (e.key === 'Enter') {
        e.preventDefault();
        const opt = filteredOptions.value[highlightedIndex.value];
        if (opt) selectOption(opt);
    }
};

const onClickOutside = (e) => {
    if (!isOpen.value) return;
    const inTrigger = triggerRef.value?.contains(e.target);
    const inDropdown = dropdownRef.value?.contains(e.target);
    if (!inTrigger && !inDropdown) {
        close();
    }
};

watch(isOpen, (val) => {
    if (val) {
        window.addEventListener('scroll', updatePosition, true);
        window.addEventListener('resize', updatePosition);
    } else {
        window.removeEventListener('scroll', updatePosition, true);
        window.removeEventListener('resize', updatePosition);
    }
});

onMounted(() => {
    document.addEventListener('mousedown', onClickOutside);
});

onUnmounted(() => {
    document.removeEventListener('mousedown', onClickOutside);
    window.removeEventListener('scroll', updatePosition, true);
    window.removeEventListener('resize', updatePosition);
});
</script>

<template>
    <div class="relative w-full">
        <button
            ref="triggerRef"
            type="button"
            :disabled="disabled"
            :aria-expanded="isOpen"
            class="w-full flex items-center justify-between gap-2 border bg-white dark:bg-gray-800 text-left transition-all outline-none disabled:opacity-50 disabled:cursor-not-allowed"
            :class="[
                sizeClasses,
                isOpen
                    ? 'border-[#435ebe] ring-2 ring-[#435ebe]/20 text-gray-900 dark:text-white'
                    : 'border-gray-300 dark:border-gray-700 text-gray-900 dark:text-gray-100 hover:border-gray-400 dark:hover:border-gray-600',
            ]"
            @click="toggle"
            @keydown="onKeydown"
        >
            <span class="truncate" :class="!selectedOption && 'text-gray-400 dark:text-gray-500'">
                {{ selectedOption ? selectedOption.label : placeholder }}
            </span>
            <svg
                class="w-4 h-4 shrink-0 text-gray-400 transition-transform duration-150"
                :class="isOpen && 'rotate-180 text-[#435ebe]'"
                fill="none"
                viewBox="0 0 24 24"
                stroke="currentColor"
                stroke-width="1.75"
            >
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
            </svg>
        </button>

        <!-- Hidden input for native required validation if needed -->
        <input
            v-if="required"
            tabindex="-1"
            aria-hidden="true"
            class="sr-only"
            :value="modelValue ?? ''"
            required
            @invalid.prevent="open"
        />

        <Teleport to="body">
            <Transition
                enter-active-class="transition ease-out duration-100"
                enter-from-class="opacity-0 -translate-y-1 scale-[0.98]"
                enter-to-class="opacity-100 translate-y-0 scale-100"
                leave-active-class="transition ease-in duration-75"
                leave-from-class="opacity-100 translate-y-0 scale-100"
                leave-to-class="opacity-0 -translate-y-1 scale-[0.98]"
            >
                <div
                    v-if="isOpen"
                    ref="dropdownRef"
                    :style="dropdownStyle"
                    class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-xl shadow-xl overflow-hidden"
                    @keydown="onKeydown"
                >
                    <div v-if="isSearchable" class="p-2 border-b border-gray-100 dark:border-gray-800">
                        <input
                            ref="searchInputRef"
                            v-model="query"
                            type="text"
                            :placeholder="searchPlaceholder"
                            class="w-full px-2.5 py-1.5 text-xs rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-gray-900 dark:text-gray-100 focus:border-[#435ebe] focus:ring-1 focus:ring-[#435ebe] outline-none"
                        />
                    </div>

                    <ul class="max-h-56 overflow-y-auto py-1 text-sm">
                        <li v-if="filteredOptions.length === 0" class="px-3 py-2.5 text-xs text-gray-400 text-center">
                            Tidak ada pilihan
                        </li>
                        <li
                            v-for="(opt, idx) in filteredOptions"
                            :key="`${idx}-${opt.value}`"
                            class="px-3 py-2 flex items-center justify-between gap-2 cursor-pointer transition-colors text-xs sm:text-sm"
                            :class="[
                                opt.disabled && 'opacity-40 cursor-not-allowed',
                                String(opt.value ?? '') === String(modelValue ?? '')
                                    ? 'bg-[#435ebe]/10 text-[#435ebe] dark:text-blue-400 font-semibold'
                                    : idx === highlightedIndex
                                        ? 'bg-gray-100 dark:bg-gray-800 text-gray-900 dark:text-white'
                                        : 'text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800/70',
                            ]"
                            @mouseenter="highlightedIndex = idx"
                            @click="selectOption(opt)"
                        >
                            <span class="truncate">{{ opt.label }}</span>
                            <svg
                                v-if="String(opt.value ?? '') === String(modelValue ?? '')"
                                class="w-4 h-4 shrink-0 text-[#435ebe] dark:text-blue-400"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                                stroke-width="2"
                            >
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                        </li>
                    </ul>
                </div>
            </Transition>
        </Teleport>
    </div>
</template>
