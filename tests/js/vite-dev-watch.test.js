// @vitest-environment node
import { mkdtempSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import path from 'node:path';
import { afterEach, beforeEach, describe, expect, it } from 'vitest';
import igDevWatch, { isUnwatched } from '../../resources/js/vite-dev-watch.js';

const root = '/app';

describe('isUnwatched', () => {
    it.each([
        '/app/resources/js/app.js',
        '/app/vendor',
        '/app/vendor/internetguru',
        '/app/vendor/internetguru/laravel-common',
        '/app/vendor/internetguru/laravel-common/resources/sass/_chip.scss',
        '/app/storage/app/public/images/logo.png',
        '/app/storage',
    ])('watches %s', (file) => {
        expect(isUnwatched(file, root)).toBe(false);
    });

    it.each([
        '/app/vendor/laravel/framework/src/Foundation/Application.php',
        '/app/vendor/internetguru-foo/package/index.js',
        '/app/vendor/internetguru/laravel-common/vendor/autoload.php',
        '/app/vendor/internetguru/laravel-common/node_modules/vitest/index.js',
        '/app/storage/framework/views/abc.php',
        '/app/storage/framework/cache/data/ab/cd/ef',
        '/app/storage/logs/laravel.log',
    ])('ignores %s', (file) => {
        expect(isUnwatched(file, root)).toBe(true);
    });

    it('ignores relative to the root it is given', () => {
        expect(isUnwatched('/srv/site/vendor/laravel/framework/x.php', '/srv/site')).toBe(true);
        expect(isUnwatched('/app/vendor/laravel/framework/x.php', '/srv/site')).toBe(false);
    });
});

describe('igDevWatch', () => {
    it('runs only on the dev server', () => {
        expect(igDevWatch().apply).toBe('serve');
    });

    it('adds its rule to the watcher, relative to the resolved root', () => {
        const plugin = igDevWatch();
        const [matcher] = plugin.config().server.watch.ignored;
        plugin.configResolved({ root: '/srv/site' });

        expect(matcher('/srv/site/vendor/laravel/framework/x.php')).toBe(true);
        expect(matcher('/srv/site/resources/js/app.js')).toBe(false);
    });

    describe('the address of the assets', () => {
        let appRoot;
        beforeEach(() => {
            appRoot = mkdtempSync(path.join(tmpdir(), 'ig-vite-'));
        });
        afterEach(() => rmSync(appRoot, { recursive: true }));

        const hmr = (server) => igDevWatch().config({ root: appRoot, server }).server.hmr;

        it('is APP_WWW of the .env', () => {
            writeFileSync(path.join(appRoot, '.env'), 'APP_NAME=Site\nAPP_WWW="192.168.1.5"\n');
            expect(hmr()).toEqual({ host: '192.168.1.5' });
            expect(hmr({ hmr: true })).toEqual({ host: '192.168.1.5' });
            // laravel-vite-plugin leaves an empty object in the container
            expect(hmr({ hmr: {} })).toEqual({ host: '192.168.1.5' });
        });

        it('is localhost without APP_WWW or without a .env', () => {
            expect(hmr()).toEqual({ host: 'localhost' });
            writeFileSync(path.join(appRoot, '.env'), 'APP_WWW=\n');
            expect(hmr()).toEqual({ host: 'localhost' });
        });

        it.each([{ hmr: { host: 'site.test' } }, { hmr: false }])('leaves %j to the application', (server) => {
            expect(hmr(server)).toBeUndefined();
        });
    });
});
