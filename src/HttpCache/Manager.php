<?php

namespace Hgabka\UtilsBundle\HttpCache;

use FilesystemIterator;
use FOS\HttpCacheBundle\CacheManager;
use Symfony\Component\Filesystem\Filesystem;

use function defined;

use const DIRECTORY_SEPARATOR;

class Manager
{
    protected ?string $cacheDir = null;

    /**
     * For the future...
     *
     * @var CacheManager
     */
    protected $fosHttpCacheManager;

    /**
     * Manager constructor.
     *
     * @param string $cacheDir
     */
    public function __construct(
        $cacheDir,
        protected Filesystem $filesystem,
        ?CacheManager $fosHttpCacheManager = null,
    ) {
        $this->cacheDir = $cacheDir;

        $this->fosHttpCacheManager = $fosHttpCacheManager;
    }

    public function forcePurgeAll(): void
    {
        $cacheDir = $this->cacheDir . DIRECTORY_SEPARATOR . 'http_cache';
        if ($this->filesystem->exists($cacheDir) && is_dir($cacheDir)) {
            $this->filesystem->remove(new FilesystemIterator($cacheDir));
        }
        if (defined('apc_clear_cache')) {
            apc_clear_cache();
            apc_clear_cache('user');
            apc_clear_cache('opcode');
        }
    }
}
