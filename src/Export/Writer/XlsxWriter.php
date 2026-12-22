<?php

namespace Hgabka\UtilsBundle\Export\Writer;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Exception;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

use function chr;
use function is_array;

class XlsxWriter implements TypedWriterInterface
{
    public const int LABEL_COLUMN = 1;

    protected ?int $position = null;

    private ?Spreadsheet $phpExcelObject = null;

    /** @var array<mixed> */
    private array $headerColumns = [];

    private ?string $filename = null;

    public function __construct(?string $filename)
    {
        $this->filename = $filename;
        $this->position = 2;
    }

    public function getDefaultMimeType(): string
    {
        return 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
    }

    public function getFormat(): string
    {
        return 'xlsx';
    }

    /**
     * Create PHPExcel object and set defaults.
     */
    public function open(): void
    {
        $this->phpExcelObject = new Spreadsheet();
    }

    /**
     * {@inheritdoc}
     *
     * @param array<mixed> $data
     */
    public function write(array $data): void
    {
        $this->init($data);
        foreach ($data as $header => $value) {
            $cell = $this->getColumn($header);
            $column = $this->headerColumns[$header];
            if (is_array($value)) {
                $this->setCellValue($cell, $value['value']);
                if (isset($value['format'])) {
                    $this->getActiveSheet()->getStyle($column . '2:' . $column . $this->position)->getNumberFormat()->setFormatCode($value['format']);
                }
                if (str_contains($value['value'], "\r") || str_contains($value['value'], "\n")) {
                    $this->getActiveSheet()->getStyle($column . '2:' . $column . $this->position)->getAlignment()->setWrapText(true);
                }
            } else {
                $this->setCellValue($cell, $value);
                if (str_contains($value, "\r") || str_contains($value, "\n")) {
                    $this->getActiveSheet()->getStyle($column . '2:' . $column . $this->position)->getAlignment()->setWrapText(true);
                }
            }
        }
        ++$this->position;
    }

    /**
     * Save Excel file.
     *
     * @throws Exception
     */
    public function close(): void
    {
        $this->phpExcelObject->getActiveSheet()->setSelectedCell('A1');
        $writer = new Xlsx($this->phpExcelObject);
        $writer->save($this->filename);
    }

    /**
     * Returns letter for number based on Excel columns.
     */
    public static function formatColumnName(int $number): string
    {
        for ($char = ''; $number >= 0; $number = (int) ($number / 26) - 1) {
            $char = chr($number % 26 + 0x41) . $char;
        }

        return $char;
    }

    /**
     *  Set labels.
     *
     * @param array<mixed> $data
     */
    protected function init(array $data): void
    {
        if ($this->position > 2) {
            return;
        }
        $i = 0;
        foreach ($data as $header => $value) {
            $column = self::formatColumnName($i);
            $this->setHeader($column, $header);
            ++$i;
        }
        $this->setBoldLabels();
    }

    private function getActiveSheet(): Worksheet
    {
        return $this->phpExcelObject->getActiveSheet();
    }

    /**
     * Makes header bold.
     */
    private function setBoldLabels(): void
    {
        $this->getActiveSheet()->getStyle(
            sprintf(
                '%s1:%s1',
                reset($this->headerColumns),
                end($this->headerColumns)
            )
        )->getFont()->setBold(true);
    }

    /**
     * Sets cell value.
     */
    private function setCellValue(string $column, string $value): void
    {
        $this->getActiveSheet()->setCellValue($column, $value);
    }

    /**
     * Set column label and make column auto size.
     */
    private function setHeader(string $column, string $value): void
    {
        $this->setCellValue($column . self::LABEL_COLUMN, $value);
        $this->getActiveSheet()->getColumnDimension($column)->setAutoSize(true);
        $this->headerColumns[$value] = $column;
    }

    /**
     * Get column name.
     */
    private function getColumn(string $name): string
    {
        return $this->headerColumns[$name] . $this->position;
    }
}
