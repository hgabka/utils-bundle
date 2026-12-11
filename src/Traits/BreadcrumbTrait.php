<?php

namespace Hgabka\UtilsBundle\Traits;

use Hgabka\UtilsBundle\Breadcrumb\BreadcrumbManager;
use Symfony\Contracts\Service\Attribute\Required;

// @phpstan-ignore trait.unused
trait BreadcrumbTrait
{
    protected ?BreadcrumbManager $breadcrumbManager = null;

    #[Required]
    public function setBreadcrumbManager(BreadcrumbManager $breadcrumbManager): void
    {
        $this->breadcrumbManager = $breadcrumbManager;
    }
}
