<?php

namespace Hgabka\UtilsBundle\Imagine\Filter;

use Imagine\Exception\InvalidArgumentException;
use Imagine\Exception\RuntimeException;
use Imagine\Filter\FilterInterface;
use Imagine\Image\Box;
use Imagine\Image\ImageInterface;

class Fit implements FilterInterface
{
    public const string MODE_OUTBOUND = 'outbound';
    public const string MODE_INSET = 'inset';

    private ?int $width = null;

    private ?int $height = null;

    private ?string $mode = null;

    /**
     * Fit constructor.
     */
    public function __construct(?int $width, ?int $height, string $mode = self::MODE_INSET)
    {
        $this->width = $width;
        $this->height = $height;
        $this->mode = $mode;
    }

    /**
     * @throws InvalidArgumentException
     * @throws RuntimeException
     */
    public function apply(ImageInterface $image): ImageInterface
    {
        $origWidth = $image->getSize()->getWidth();
        $origHeight = $image->getSize()->getHeight();

        $imgWidth = $this->width;
        $imgHeight = $this->height;
        $mode = $this->mode;

        if ($origWidth === $imgWidth && $imgHeight === $origHeight) {
            return $image;
        }

        if (null === $imgWidth || null === $imgHeight) {
            if (null === $imgHeight) {
                $imgHeight = (int) ceil(($imgWidth / $origWidth) * $origHeight);
            } elseif (null === $imgWidth) {
                $imgWidth = (int) ceil(($imgHeight / $origHeight) * $origWidth);
            }
        }

        if (self::MODE_OUTBOUND !== $mode) {
            if ($imgWidth / $origWidth < $imgHeight / $origHeight) {
                $newWidth = $imgWidth;
                $newHeight = ceil($origHeight * ($newWidth / $origWidth));
            } else {
                $newHeight = $imgHeight;
                $newWidth = ceil($origWidth * ($newHeight / $origHeight));
            }
        } else {
            if ($imgWidth / $origWidth > $imgHeight / $origHeight) {
                $newWidth = $imgWidth;
                $newHeight = ceil($origHeight * ($newWidth / $origWidth));
            } else {
                $newHeight = $imgHeight;
                $newWidth = ceil($origWidth * ($newHeight / $origHeight));
            }
        }

        return $image->resize(new Box((int) $newWidth, (int) $newHeight));
    }
}
