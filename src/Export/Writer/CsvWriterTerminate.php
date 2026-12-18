<?php

namespace Hgabka\UtilsBundle\Export\Writer;

use n;
use php_user_filter;

use const PSFS_PASS_ON;

/**
 * Stream filter of the csv writer: it replaces the line terminators (n) of the written csv with the configured one.
 */
class CsvWriterTerminate extends php_user_filter
{
    public const string FILTER_NAME = 'filterTerminate';

    /**
     * @param resource $in
     * @param resource $out
     * @param int      $consumed
     */
    public function filter(mixed $in, mixed $out, mixed &$consumed, bool $closing): int
    {
        $terminate = is_array($this->params) && is_string($this->params['terminate'] ?? null) ? $this->params['terminate'] : "\n";

        while ($bucket = stream_bucket_make_writeable($in)) {
            $bucket->data = str_replace("\n", $terminate, $bucket->data);
            $consumed += $bucket->datalen;
            stream_bucket_append($out, $bucket);
        }

        return PSFS_PASS_ON;
    }
}
