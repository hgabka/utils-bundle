<?php

namespace Hgabka\UtilsBundle\Validator\Constraints;

use Attribute;
use Symfony\Component\Validator\Attribute\HasNamedArguments;
use Symfony\Component\Validator\Constraint;

#[Attribute]
class Recaptcha extends Constraint
{
    public string $message = 'hg_utils.recaptcha.message';

    public string $action = 'utils';

    #[HasNamedArguments]
    public function __construct(
        public string $mode = 'normal',
        public float $minimumScore = 0.2,
        ?string $action = 'utils',
        ?array $groups = null,
        mixed $payload = null,
    ) {
        parent::__construct([], $groups, $payload);

        $this->action = $action;
    }
}
