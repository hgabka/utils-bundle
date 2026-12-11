<?php

namespace Hgabka\UtilsBundle\Export\Writer;

interface WriterInterface
{
    public function open(): void;

    /**
     * @param array<mixed> $data
     */
    public function write(array $data): void;

    public function close(): void;
}
