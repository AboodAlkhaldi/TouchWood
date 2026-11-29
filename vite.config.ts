import { defineConfig } from 'vite';
import { fileURLToPath, URL } from 'node:url';
import laravel from 'laravel-vite-plugin';
import react from '@vitejs/plugin-react';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.tsx'],
            ssr: 'resources/js/ssr.tsx',
            refresh: true,
        }),
        react(),
        tailwindcss(),
    ],
    resolve: {
        // The same aliases tsconfig.json declares, so an import reads the same to the editor, to
        // the type checker and to the bundler.
        alias: [
            { find: '@', replacement: fileURLToPath(new URL('./resources/js', import.meta.url)) },
            // shadcn's `cn`, told about Geist's type scale; only the bare name, so `cn/config`
            // inside it still reaches the package (resources/js/lib/cn.ts).
            { find: /^cn$/, replacement: fileURLToPath(new URL('./resources/js/lib/cn.ts', import.meta.url)) },
        ],
    },
    build: {
        modulePreload: {
            // The shop footer's newsletter box (ops.md §4.15 O11) loads after the page has drawn, so nothing waits on
            // its parts: the list of them to fetch ahead is left out of the layout every shop page carries. The same
            // for the panel's header search dialog (flags-2026-11.md S7), fetched the first time it is opened: its
            // list of 21 files was 358 bytes gzipped on every admin page (measured 2026-11-20).
            resolveDependencies: (filename, deps) => (filename.includes('NewsletterBox') || filename.includes('AdminSearchDialog') ? [] : deps),
        },
    },
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
