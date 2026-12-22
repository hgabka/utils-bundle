<?php

namespace Hgabka\UtilsBundle\Validator\Constraints;

use Hgabka\UtilsBundle\Validator\TaxValidator;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

class TaxIdValidator extends ConstraintValidator
{
    public function __construct(private readonly TaxValidator $taxValidator)
    {
    }

    /**
     * @throws UnexpectedTypeException
     */
    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof TaxId) {
            throw new UnexpectedTypeException($constraint, TaxId::class);
        }

        if (null === $value || '' === $value) {
            return;
        }

        if (!$this->taxValidator->validateTaxId($value)) {
            $this->context->buildViolation($constraint->message)
                          ->addViolation();
        }
    }
}
