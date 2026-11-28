/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/**/*.blade.php',
        './resources/**/*.js',
    ],
    theme: {
        extend: {
            colors: {
                brand: {
                    DEFAULT: '#FCD535',
                    active: '#F0B90B',
                    disabled: '#3A3A1F',
                },
                canvas: {
                    dark: '#0B0E11',
                    light: '#FFFFFF',
                },
                surface: {
                    'card-dark': '#1E2329',
                    'elevated-dark': '#2B3139',
                    'soft-light': '#FAFAFA',
                    'strong-light': '#F5F5F5',
                },
                hairline: {
                    dark: '#2B3139',
                    light: '#EAECEF',
                    strong: '#CDD1D6',
                },
                ink: {
                    DEFAULT: '#181A20',
                    dark: '#EAECEF',
                    muted: '#707A8A',
                    'muted-strong': '#929AA5',
                },
                status: {
                    layak: '#0ECB81',
                    perhatian: '#F0B90B',
                    tidak: '#F6465D',
                    info: '#3B82F6',
                },
            },
            fontFamily: {
                sans: ['Inter', '-apple-system', 'BlinkMacSystemFont', 'Segoe UI', 'Roboto', 'sans-serif'],
                mono: ['JetBrains Mono', 'IBM Plex Sans', 'monospace'],
            },
            borderRadius: {
                xs: '2px',
                sm: '4px',
                md: '6px',
                lg: '8px',
                xl: '12px',
            },
        },
    },
    plugins: [],
};
