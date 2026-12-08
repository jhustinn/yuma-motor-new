<script setup>
import { computed, ref, watch } from 'vue';

const props = defineProps({
    modelValue: {
        type: [Number, String, null],
        default: 0,
    },
    prefix: {
        type: String,
        default: '',
    },
    placeholder: {
        type: String,
        default: '0',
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

const formatDigits = (val) => {
    const num = Math.round(Number(val || 0));
    if (!Number.isFinite(num) || num <= 0) return '';
    return new Intl.NumberFormat('id-ID').format(num);
};

const displayValue = ref(formatDigits(props.modelValue));

watch(
    () => props.modelValue,
    (newVal) => {
        const formatted = formatDigits(newVal);
        if (formatted !== displayValue.value) {
            displayValue.value = formatted;
        }
    }
);

const sizeClasses = computed(() => ({
    xs: 'px-2 py-1 text-xs rounded',
    sm: 'px-2.5 py-1.5 text-xs rounded-lg',
    md: 'px-3 py-2 text-sm rounded-lg',
}[props.size] || 'px-3 py-2 text-sm rounded-lg'));

const onInput = (e) => {
    const digits = String(e.target.value || '').replace(/\D/g, '');
    const num = digits ? parseInt(digits, 10) : 0;
    const formatted = digits ? new Intl.NumberFormat('id-ID').format(num) : '';
    displayValue.value = formatted;
    e.target.value = formatted;
    emit('update:modelValue', num);
    emit('change', num);
};

const onFocus = (e) => {
    e.target.select();
};
</script>

<template>
    <div class="relative flex items-center w-full">
        <span
            v-if="prefix"
            class="absolute left-2.5 text-xs font-medium text-gray-400 dark:text-gray-500 pointer-events-none select-none"
        >
            {{ prefix }}
        </span>
        <input
            type="text"
            inputmode="numeric"
            :value="displayValue"
            :placeholder="placeholder"
            :disabled="disabled"
            :required="required"
            :class="[
                sizeClasses,
                prefix ? 'pl-8' : '',
                'w-full border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-900 dark:text-white text-right tabular-nums focus:outline-none focus:border-[#435ebe] focus:ring-2 focus:ring-[#435ebe]/20 disabled:opacity-60',
            ]"
            @input="onInput"
            @focus="onFocus"
        />
    </div>
</template>
