import { existsSync, readFileSync } from 'node:fs';
import path from 'node:path';
import { parseEnv } from 'node:util';

/**
 * Keeps the Vite dev server from watching what it never bundles: vendor/ apart from the
 * Internet Guru packages (and their own vendor/ and node_modules/), and Laravel's runtime
 * storage. Watching them uses up the Linux limit on watched files that every app shares.
 * Pages load their assets from APP_WWW, the computer's network address in a local `.env`,
 * so they work on external devices too; the application's own `server.hmr.host` wins.
 * The dev server only; a build never loads it.
 *
 * Register it in the application's `vite.config.js`:
 *
 *     import igDevWatch from './vendor/internetguru/laravel-common/resources/js/vite-dev-watch.js';
 *
 *     plugins: [laravel({ ... }), igDevWatch()],
 *
 * @return {import('vite').Plugin}
 */
export default function igDevWatch() {
    let root = process.cwd();

    return {
        name: 'ig-common-dev-watch',
        apply: 'serve',
        config: (config = {}) => ({
            server: {
                ...(config.server?.hmr !== false && !config.server?.hmr?.host && { hmr: { host: devHost(config.root ?? root) } }),
                watch: {
                    ignored: [(file) => isUnwatched(file, root)],
                },
            },
        }),
        configResolved(config) {
            root = config.root;
        },
    };
}

/**
 * @param {string} root the application's root
 * @return {string}
 */
function devHost(root) {
    const file = path.join(root, '.env');
    return (existsSync(file) && parseEnv(readFileSync(file, 'utf8')).APP_WWW) || 'localhost';
}

/**
 * @param {string} file an absolute path
 * @param {string} root the application's root
 * @return {boolean}
 */
export function isUnwatched(file, root) {
    const inRoot = (...parts) => file.startsWith(path.join(root, ...parts) + path.sep);
    // storage/app stays watched: public/storage links to it
    if (inRoot('storage', 'framework') || inRoot('storage', 'logs')) {
        return true;
    }
    if (!inRoot('vendor')) {
        return false;
    }
    const igVendorDir = path.join(root, 'vendor', 'internetguru') + path.sep;
    // The watcher asks about the directory itself first and never enters an ignored one
    if (file + path.sep === igVendorDir) {
        return false;
    }
    if (!file.startsWith(igVendorDir)) {
        return true;
    }
    const packageDir = file.slice(igVendorDir.length).split(path.sep)[1];
    return packageDir === 'vendor' || packageDir === 'node_modules';
}
