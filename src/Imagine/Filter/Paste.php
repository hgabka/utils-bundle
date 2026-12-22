<?php

namespace Hgabka\UtilsBundle\Imagine\Filter;

use Imagine\Exception\InvalidArgumentException;
use Imagine\Exception\RuntimeException;
use Imagine\Filter\FilterInterface;
use Imagine\Image\Box;
use Imagine\Image\ImageInterface;
use Imagine\Image\ImagineInterface;
use Imagine\Image\Point;

class Paste implements FilterInterface
{
    private ?int $width = null;

    private ?int $height = null;

    private ?string $color = null;

    private ?string $position = null;

    private ?int $transparency = null;

    private ?ImagineInterface $imagine = null;

    /**
     * Paste constructor.
     */
    public function __construct(?ImagineInterface $imagine, ?int $width, ?int $height, string $position = 'center', string $color = '#fff', int $transparency = 0)
    {
        $this->imagine = $imagine;
        $this->width = $width ?? 0;
        $this->height = $height ?? 0;
        $this->color = $color;
        $this->transparency = $transparency;
        $this->position = $position;
    }

    /**
     * @throws InvalidArgumentException
     * @throws RuntimeException
     */
    public function apply(ImageInterface $image): ImageInterface
    {
        $imageWidth = $image->getSize()->getWidth();
        $imageHeight = $image->getSize()->getHeight();

        if ($this->width < $imageWidth || $this->height < $imageHeight
            || ($this->width === $imageWidth && $this->height === $imageHeight)
        ) {
            return $image;
        }

        $background = $image->palette()->color(
            $this->color,
            $this->transparency
        );

        $position = strtolower($this->position);

        if (false !== strstr($position, 'top')) {
            $top = 0;
        } elseif (false !== strstr($position, 'bottom')) {
            $top = $this->height - $imageHeight;
        } else {
            $top = (int) ceil(($this->height - $imageHeight) / 2);
        }

        if (false !== strstr($position, 'left')) {
            $left = 0;
        } elseif (false !== strstr($position, 'right')) {
            $left = $this->width - $imageWidth;
        } else {
            $left = (int) ceil(($this->width - $imageWidth) / 2);
        }

        $newSize = new Box($this->width, $this->height);

        $canvas = $this->imagine->create($newSize, $background);

        return $canvas->paste($image, new Point($left, $top));
    }
}
