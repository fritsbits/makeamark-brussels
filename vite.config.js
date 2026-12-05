import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import { defineConfig, loadEnv } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

// Herd serves the app over https. A plain http dev server is blocked as mixed content in some
// browsers, so serve Vite over TLS with Herd's certificate for the app host when it exists.
const appUrl = (() => {
    try {
        return new URL(loadEnv('', process.cwd(), 'APP_').APP_URL);
    } catch {
        return null;
    }
})();
const appHost = appUrl?.hostname ?? null;
const herdCerts = path.join(os.homedir(), 'Library/Application Support/Herd/config/valet/Certificates');
const detectTls = appHost && fs.existsSync(path.join(herdCerts, `${appHost}.crt`)) ? appHost : false;

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
            detectTls,
        }),
        tailwindcss(),
    ],
    server: {
        // Absolute paths in the CSS (fonts) resolve against the dev server, which does not serve public/.
        proxy: appUrl ? { '/fonts': { target: appUrl.origin, secure: false } } : undefined,
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
