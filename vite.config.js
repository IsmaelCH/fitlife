import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { createHash } from 'node:crypto';
import { existsSync, readFileSync, writeFileSync } from 'node:fs';
import { resolve } from 'node:path';

/**
 * Adds an "integrity" (sha384) hash to every entry of the Vite manifest.
 * Laravel's @vite directive reads that key and emits integrity="..." on
 * the generated <script>, <link rel="stylesheet"> and preload tags.
 */
function manifestSri() {
    let outDir;
    let manifestPath;

    return {
        name: 'manifest-sri',
        apply: 'build',
        enforce: 'post',
        configResolved(config) {
            outDir = resolve(config.root, config.build.outDir);
            const manifest = config.build.manifest;
            manifestPath = resolve(outDir, typeof manifest === 'string' ? manifest : '.vite/manifest.json');
        },
        writeBundle: {
            sequential: true,
            order: 'post',
            handler() {
                if (!existsSync(manifestPath)) {
                    return;
                }

                const manifest = JSON.parse(readFileSync(manifestPath, 'utf8'));

                for (const chunk of Object.values(manifest)) {
                    const file = resolve(outDir, chunk.file);
                    if (existsSync(file)) {
                        chunk.integrity = 'sha384-' + createHash('sha384').update(readFileSync(file)).digest('base64');
                    }
                }

                writeFileSync(manifestPath, JSON.stringify(manifest, null, 2));
            },
        },
    };
}

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/fonts.css', 'resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
        manifestSri(),
    ],
    server: {
        // Same binding as Vite's default, but makes public/hot say "localhost"
        // instead of "[::1]", which CSP source lists cannot express.
        host: 'localhost',
    },
});
