import { ref, watch, onMounted } from 'vue';

const isDark = ref(false);

export function useTheme() {
    const toggle = () => {
        isDark.value = !isDark.value;
    };

    const setDark = (value) => {
        isDark.value = Boolean(value);
    };

    onMounted(() => {
        const savedExplicit = localStorage.getItem('theme_mode');
        isDark.value = savedExplicit === 'dark';
        document.documentElement.classList.toggle('dark', isDark.value);
    });

    watch(isDark, (value) => {
        if (typeof window !== 'undefined') {
            localStorage.setItem('theme_mode', value ? 'dark' : 'light');
            localStorage.setItem('theme', value ? 'dark' : 'light');
            document.documentElement.classList.toggle('dark', value);
        }
    });

    return {
        isDark,
        toggle,
        setDark,
    };
}
