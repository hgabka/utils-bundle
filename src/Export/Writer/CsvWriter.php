<?php

namespace Hgabka\UtilsBundle\Export\Writer;

use Hgabka\UtilsBundle\Export\Exception\InvalidDataFormatException;
use RuntimeException;

use function chr;

use const STREAM_FILTER_WRITE;

class CsvWriter implements TypedWriterInterface
{
    protected ?string $filename = null;

    protected ?string $delimiter = null;

    protected ?string $enclosure = null;

    protected ?string $escape = null;

    /**
     * @var null|resource
     */
    protected mixed $file = null;

    protected ?bool $showHeaders = null;

    protected ?int $position = null;

    protected ?bool $withBom = null;

    private ?string $terminate = null;

    /**
     * @throws RuntimeException
     */
    public function __construct(
        string $filename,
        string $delimiter = ',',
        string $enclosure = '"',
        string $escape = '\\',
        bool $showHeaders = true,
        bool $withBom = false,
        string $terminate = "\n",
    ) {
        $this->filename = $filename;
        $this->delimiter = $delimiter;
        $this->enclosure = $enclosure;
        $this->escape = $escape;
        $this->showHeaders = $showHeaders;
        $this->terminate = $terminate;
        $this->position = 0;
        $this->withBom = $withBom;

        if (is_file($filename)) {
            throw new RuntimeException(sprintf('The file %s already exist', $filename));
        }
    }

    /**
     * {@inheritdoc}
     */
    final public function getDefaultMimeType(): string
    {
        return 'text/csv';
    }

    /**
     * {@inheritdoc}
     */
    final public function getFormat(): string
    {
        return 'csv';
    }

    /**
     * {@inheritdoc}
     *
     * @throws RuntimeException
     */
    public function open(): void
    {
        $file = fopen($this->filename, 'w', false);
        if (false === $file) {
            throw new RuntimeException(sprintf('Cannot open the file "%s" for writing', $this->filename));
        }
        $this->file = $file;
        if ("\n" !== $this->terminate) {
            if (!in_array(CsvWriterTerminate::FILTER_NAME, stream_get_filters(), true)) {
                stream_filter_register(CsvWriterTerminate::FILTER_NAME, CsvWriterTerminate::class);
            }
            stream_filter_append($this->file, CsvWriterTerminate::FILTER_NAME, STREAM_FILTER_WRITE, ['terminate' => $this->terminate]);
        }
        if (true === $this->withBom) {
            fprintf($this->file, chr(0xEF) . chr(0xBB) . chr(0xBF));
        }
    }

    /**
     * {@inheritdoc}
     */
    public function close(): void
    {
        fclose($this->file);
    }

    /**
     * {@inheritdoc}
     *
     * @param array<mixed> $data
     *
     * @throws InvalidDataFormatException
     */
    public function write(array $data): void
    {
        if (0 === $this->position && $this->showHeaders) {
            $this->addHeaders($data);

            ++$this->position;
        }

        $result = @fputcsv($this->file, $data, $this->delimiter, $this->enclosure, $this->escape);

        if (!$result) {
            throw new InvalidDataFormatException();
        }

        ++$this->position;
    }

    /**
     * @param array<mixed> $data
     */
    protected function addHeaders(array $data): void
    {
        $headers = [];
        foreach ($data as $header => $value) {
            $headers[] = $header;
        }

        fputcsv($this->file, $headers, $this->delimiter, $this->enclosure, $this->escape);
    }
}
