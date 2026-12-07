import { ref, watch, onMounted } from 'vue';

const STORAGE_KEY = 'tnll-theme';
const theme = ref('light');

/**
 * Composable for dark/light mode toggle with localStorage persistence.
 * Respects user's OS preference on first visit.
 */
export function useTheme() {
    const initTheme = () => {
        const stored = localStorage.getItem(STORAGE_KEY);
        if (stored) {
            theme.value = stored;
        } else if (window.matchMedia?.('(prefers-color-scheme: dark)').matches) {
            theme.value = 'dark';
        }
        applyTheme();
    };

    const applyTheme = () => {
        document.documentElement.setAttribute('data-theme', theme.value);
        document.documentElement.classList.toggle('dark', theme.value === 'dark');
    };

    const toggleTheme = () => {
        theme.value = theme.value === 'dark' ? 'light' : 'dark';
        localStorage.setItem(STORAGE_KEY, theme.value);
        applyTheme();
    };

    const isDark = () => theme.value === 'dark';

    // Watch for changes from other tabs
    if (typeof window !== 'undefined') {
        window.addEventListener('storage', (e) => {
            if (e.key === STORAGE_KEY && e.newValue) {
                theme.value = e.newValue;
                applyTheme();
            }
        });
    }

    onMounted(initTheme);

    return { theme, toggleTheme, isDark };
}
