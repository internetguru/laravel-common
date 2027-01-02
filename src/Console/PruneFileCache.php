<?php

namespace InternetGuru\LaravelCommon\Console;

use Illuminate\Cache\FileStore;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

// The file store deletes an expired entry only when the same key is read again, which a guest's throttle counter never is
class PruneFileCache extends Command
{
    // How a visitor's location stored before 15.11 begins: an object with the IP address, kept forever
    private const OLD_LOCATION = 'O:21:"Torann\GeoIP\Location":';

    protected $signature = 'ig-common:prune-file-cache {--store= : The cache store, by default the rate limiter\'s}';

    protected $description = 'Delete expired entries from a file cache store';

    public function handle(): int
    {
        $name = $this->option('store') ?: config('cache.limiter') ?: config('cache.default');
        $store = Cache::store($name)->getStore();

        if (! $store instanceof FileStore || ! is_dir($store->getDirectory())) {
            $this->info("The [$name] cache store keeps no files; nothing to prune.");

            return self::SUCCESS;
        }

        $deleted = 0;
        $entries = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($store->getDirectory(), RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($entries as $entry) {
            /** @var SplFileInfo $entry */
            if ($entry->isDir()) {
                @rmdir($entry->getPathname());
            } elseif ($this->deleteIfStale($entry->getPathname())) {
                $deleted++;
            }
        }

        $this->info("Deleted $deleted expired entries from the [$name] cache store.");

        return self::SUCCESS;
    }

    // Checked again under the lock, so an entry rewritten meanwhile is kept
    private function deleteIfStale(string $path): bool
    {
        $handle = @fopen($path, 'r');
        if ($handle === false) {
            return false;
        }

        try {
            if (! flock($handle, LOCK_EX | LOCK_NB)) {
                return false;
            }
            $expiry = fread($handle, 10);
            if (! is_string($expiry) || ! ctype_digit($expiry)) {
                return false;
            }
            if ((int) $expiry > now()->getTimestamp() && fread($handle, strlen(self::OLD_LOCATION)) !== self::OLD_LOCATION) {
                return false;
            }

            return @unlink($path);
        } finally {
            fclose($handle);
        }
    }
}
