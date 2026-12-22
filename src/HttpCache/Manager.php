<?php

namespace Hgabka\UtilsBundle\HttpCache;

use FilesystemIterator;
use Symfony\Component\Filesystem\Exception\IOException;
use Symfony\Component\Filesystem\Filesystem;
use UnexpectedValueException;

use function defined;

use const DIRECTORY_SEPARATOR;

class Manager
{
    protected ?string $cacheDir = null;

    /**
     * For the future...
     */
    protected ?object $fosHttpCacheManager = null;

    /**
     * Manager constructor.
     */
    public function __construct(
        string $cacheDir,
        protected Filesystem $filesystem,
        ?object $fosHttpCacheManager = null,
    ) {
        $this->cacheDir = $cacheDir;

        $this->fosHttpCacheManager = $fosHttpCacheManager;
    }

    /**
     * @throws IOException
     * @throws UnexpectedValueException
     */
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
