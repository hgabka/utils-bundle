<?php

namespace Hgabka\UtilsBundle\Imagine\Filter\Loader;

use Hgabka\UtilsBundle\Imagine\Filter\Paste;
use Imagine\Image\ImageInterface;
use Imagine\Image\ImagineInterface;
use Liip\ImagineBundle\Imagine\Filter\Loader\LoaderInterface;

readonly class PasteFilterLoader implements LoaderInterface
{
    /**
     * FitFilterLoader constructor.
     */
    public function __construct(protected ImagineInterface $imagine)
    {
    }

    /**
     * @param array<string, mixed> $options
     */
    public function load(ImageInterface $image, array $options = []): ImageInterface
    {
        [$width, $height] = $options['size'];

        $filter = new Paste(
            $this->imagine,
            $width,
            $height,
            $options['position'] ?? 'center',
            $options['color'] ?? '#fff',
            $options['transparency'] ?? 0,
        );

        return $filter->apply($image);
    }
}
