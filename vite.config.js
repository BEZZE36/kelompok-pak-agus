import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';
import { VitePWA } from 'vite-plugin-pwa';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
        vue({
            template: {
                transformAssetUrls: {
                    base: null,
                    includeAbsolute: false,
                },
            },
        }),
        tailwindcss({
            content: [
                './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
                './storage/framework/views/*.php',
                './resources/**/*.blade.php',
                './resources/**/*.js',
                './resources/**/*.vue',
            ],
        }),
        VitePWA({
            registerType: 'autoUpdate',
            injectRegister: 'auto',
            buildBase: '/',
            scope: '/',
            manifest: {
                name: 'TNLL Explore',
                short_name: 'TNLL',
                description: 'Jelajahi Taman Nasional Lore Lindu - Wisata alam, flora, fauna endemik Sulawesi.',
                theme_color: '#071b17',
                background_color: '#071b17',
                display: 'standalone',
                lang: 'id',
                categories: ['travel', 'tourism', 'nature'],
                icons: [
                    {
                        src: '/images/icons/tnll-icon-192.png',
                        sizes: '192x192',
                        type: 'image/png'
                    },
                    {
                        src: '/images/icons/tnll-icon-512.png',
                        sizes: '512x512',
                        type: 'image/png'
                    },
                    {
                        src: '/images/icons/tnll-icon-512.png',
                        sizes: '512x512',
                        type: 'image/png',
                        purpose: 'any maskable'
                    }
                ]
            },
            workbox: {
                globDirectory: 'public',
                globPatterns: [
                    'build/**/*.{css,ico}',
                    'build/js/app-*.js',
                    'build/js/vendor-vue-*.js',
                    'build/js/vendor-pinia-*.js',
                    'fonts/plus-jakarta-sans-latin-*.woff2',
                    'images/icons/tnll-icon-192.png',
                    'assets/tnll-logo.webp'
                ],
                runtimeCaching: [
                    {
                        // Self-hosted fonts (no third-party requests)
                        urlPattern: /\/fonts\/plus-jakarta-sans.*\.woff2$/i,
                        handler: 'CacheFirst',
                        options: {
                            cacheName: 'tnll-fonts-cache',
                            expiration: {
                                maxEntries: 10,
                                maxAgeSeconds: 60 * 60 * 24 * 365
                            },
                            cacheableResponse: {
                                statuses: [0, 200]
                            }
                        }
                    },
                    {
                        urlPattern: /\.(?:png|gif|jpg|jpeg|webp|svg)$/,
                        handler: 'CacheFirst',
                        options: {
                            cacheName: 'images-cache',
                            expiration: {
                                maxEntries: 150,
                                maxAgeSeconds: 30 * 24 * 60 * 60, // 30 days
                            }
                        }
                    },
                    {
                        // Dynamic JS chunks (e.g. pages, admin modules) loaded on-demand
                        urlPattern: /\/build\/js\/.*\.js$/,
                        handler: 'StaleWhileRevalidate',
                        options: {
                            cacheName: 'js-chunks-cache',
                            expiration: {
                                maxEntries: 60,
                                maxAgeSeconds: 7 * 24 * 60 * 60, // 7 days
                            }
                        }
                    },
                    {
                        // API responses are never cached by service worker
                        urlPattern: /\/api\//i,
                        handler: 'NetworkOnly',
                    }
                ]
            }
        }),
    ],
    resolve: {
        alias: {
            '@': '/resources/js',
        },
    },
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
    build: {
        rollupOptions: {
            output: {
                manualChunks(id) {
                    if (id.includes('node_modules/vue') ||
                        id.includes('node_modules/@vue') ||
                        id.includes('node_modules/vue-router')) {
                        return 'vendor-vue';
                    }
                    if (id.includes('node_modules/pinia')) {
                        return 'vendor-pinia';
                    }
                    if (id.includes('node_modules/gsap')) {
                        return 'vendor-gsap';
                    }
                    if (id.includes('node_modules/chart.js') ||
                        id.includes('node_modules/vue-chartjs')) {
                        return 'vendor-chart';
                    }
                    if (id.includes('node_modules/pdfmake')) {
                        return 'vendor-pdfmake';
                    }
                    if (id.includes('node_modules/ckeditor5') || id.includes('node_modules/@ckeditor')) {
                        return 'vendor-ckeditor';
                    }
                    if (id.includes('node_modules/axios')) {
                        return 'vendor-axios';
                    }
                    if (id.includes('node_modules')) {
                        return 'vendor-misc';
                    }
                },
                // Optimize chunk filenames
                chunkFileNames: 'js/[name]-[hash].js',
                entryFileNames: 'js/[name]-[hash].js',
                assetFileNames: (assetInfo) => {
                    const info = assetInfo.name.split('.');
                    const ext = info[info.length - 1];
                    if (/\.(png|jpe?g|gif|svg|webp|ico)$/.test(assetInfo.name)) {
                        return 'images/[name]-[hash][extname]';
                    }
                    if (/\.(woff2?|eot|ttf|otf)$/.test(assetInfo.name)) {
                        return 'fonts/[name]-[hash][extname]';
                    }
                    if (ext === 'css') {
                        return 'css/[name]-[hash][extname]';
                    }
                    return 'assets/[name]-[hash][extname]';
                },
            },
        },
        chunkSizeWarningLimit: 600,
        cssCodeSplit: true,
        target: 'es2020',
        minify: 'esbuild',
        esbuild: {
            drop: ['console', 'debugger'],
        },
        sourcemap: false,
        assetsInlineLimit: 4096,
        reportCompressedSize: false,
    },
    optimizeDeps: {
        include: ['vue', 'vue-router', 'pinia', 'axios'],
        exclude: ['pdfmake', 'chart.js', 'ckeditor5-premium-features'],
    },
    cacheDir: 'node_modules/.vite',
});
