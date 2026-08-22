import { defineConfig, loadEnv } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig(({ mode }) => {
    const env = loadEnv(mode, process.cwd(), '');

    // Valet secures this site as `portal.hellodeer.test`, which doesn't
    // match the project directory name (`portal`), so laravel-vite-plugin's
    // automatic cert detection won't fire on its own — point it explicitly
    // at the Valet-issued certificate for that host instead of reading the
    // cert/key files by hand. See README "Testing on a real phone" for the
    // LAN + hosts-override setup that lets a phone reach this same host.
    const devHost = env.VITE_DEV_HOST || 'portal.hellodeer.test';
    const hmrHost = env.VITE_HMR_HOST || devHost;

    return {
        plugins: [
            laravel({
                input: ['resources/css/app.css', 'resources/js/app.js'],
                refresh: true,
                detectTls: devHost,
            }),
            tailwindcss(),
        ],
        server: {
            host: '0.0.0.0',
            hmr: {
                host: hmrHost,
            },
            watch: {
                ignored: ['**/storage/framework/views/**'],
            },
        },
    };
});
