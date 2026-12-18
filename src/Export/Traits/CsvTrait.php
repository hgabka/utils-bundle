<?php

namespace Hgabka\UtilsBundle\Export\Traits;

use Hgabka\UtilsBundle\Export\ExportField;

// @phpstan-ignore trait.unused
trait CsvTrait
{
    protected array $rows = [];

    protected string $separator = ';';

    protected bool $withBOM = false;

    protected ?string $encoding = null;

    protected function init(): void
    {
    }

    /**
     * Save Excel file.
     */
    protected function saveContent(?string $filename): void
    {
        $fp = fopen($filename, 'w');
        if ($this->withBOM) {
            fwrite($fp, "\xEF\xBB\xBF");
        }
        foreach ($this->rows as $row => $data) {
            fputcsv($fp, $data, $this->separator, '"');
        }

        fclose($fp);
    }

    protected function setCellValue(mixed $column, mixed $value, ?ExportField $field = null): void
    {
        if (!array_key_exists($this->currentRow, $this->rows)) {
            $this->rows[$this->currentRow] = [];
        }

        $this->rows[$this->currentRow][$column] = stripslashes(str_replace(';', '', $value));
    }

    protected function getMimeType(): string
    {
        return 'text/csv';
    }

    protected function sanitizeForCsv(string $value): string
    {
        return stripslashes(str_replace(';', '', $value));
    }
}
