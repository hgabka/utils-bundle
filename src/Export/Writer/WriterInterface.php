<?php

namespace Hgabka\UtilsBundle\Export\Writer;

interface WriterInterface
{
    public function open(): void;

    public function write(array $data): void;

    public function close(): void;
}
