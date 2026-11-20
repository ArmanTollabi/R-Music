import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            // هر فایل CSS یا JS که مستقیم با @vite لود شود باید اینجا ثبت شود.
            // فایل‌هایی که با @import یا import داخل این‌ها آمده‌اند نیازی به ثبت جدا ندارند.
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
            ],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
