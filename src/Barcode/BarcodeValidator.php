<?php

namespace Hgabka\UtilsBundle\Barcode;

class BarcodeValidator
{
    public const string TYPE_GTIN = 'GTIN';
    public const string TYPE_EAN_8 = 'EAN-8';
    public const string TYPE_EAN = 'EAN';
    public const string TYPE_UPC = 'UPC';
    public const string TYPE_UPC_COUPON_CODE = 'UPC Coupon Code';
    public const string TYPE_EAN_RESTRICTED = 'EAN Restricted';

    private string $barcode;

    private ?string $type = null;

    private ?string $gtin14 = null;

    private ?bool $valid = null;

    public function __construct(int|string $barcode)
    {
        // Trims parsed string to remove unwanted whitespace or characters
        $this->barcode = trim((string) $barcode);
        if (preg_match('/[^0-9]/', $this->barcode)) {
            $this->valid = false;

            return;
        }

        $this->gtin14 = $this->barcode;

        $length = strlen($this->gtin14);
        $this->valid = false;

        if (($length > 11 && $length <= 14) || 8 === $length) {
            $this->gtin14 = str_repeat('0', 18 - $length) . $this->gtin14;

            $this->valid = true;

            if (!$this->checkDigitValid()) {
                $this->valid = false;
            } elseif ((int) substr($this->gtin14, 5, 1) > 2) {
                // EAN / JAN / EAN-13 code
                $this->type = static::TYPE_EAN;
            } elseif (0 === (int) substr($this->gtin14, 6, 1) && 0 === (int) substr($this->gtin14, 0, 10)) {
                // EAN-8 / GTIN-8 code
                $this->type = static::TYPE_EAN_8;
            } elseif ((int) substr($this->gtin14, 5, 1) <= 0) {
                // UPC / UCC-12 GTIN-12 code
                if (5 === (int) substr($this->gtin14, 6, 1)) {
                    $this->type = static::TYPE_UPC_COUPON_CODE;
                } elseif (13 === strlen($this->barcode)) {
                    $this->type = static::TYPE_EAN;
                } else {
                    $this->type = static::TYPE_UPC;
                }
            } elseif (0 === (int) substr($this->gtin14, 0, 6)) {
                // GTIN-14 code
                $this->type = static::TYPE_GTIN;
            } elseif (2 === (int) substr($this->gtin14, 5, 1)) {
                // restricted EAN code
                $this->type = static::TYPE_EAN_RESTRICTED;
            } else {
                // EAN code
                $this->type = static::TYPE_EAN;
            }
        }
    }

    public function getBarcode(): string
    {
        return $this->barcode;
    }

    public function getType(): ?string
    {
        return $this->type;
    }

    public function getGTIN14(): string
    {
        return substr((string) $this->gtin14, -14);
    }

    public function isValid(): ?bool
    {
        return $this->valid;
    }

    private function checkDigitValid(): bool
    {
        $gtin14 = (string) $this->gtin14;
        $calculation = 0;
        for ($i = 0; $i < (strlen($gtin14) - 1); ++$i) {
            $calculation += $i % 2 ? (int) $gtin14[$i] : (int) $gtin14[$i] * 3;
        }

        return substr((string) (10 - (int) substr((string) $calculation, -1)), -1) === substr($gtin14, -1);
    }
}
