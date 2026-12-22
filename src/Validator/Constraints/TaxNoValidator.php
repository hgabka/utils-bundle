<?php

namespace Hgabka\UtilsBundle\Validator\Constraints;

use Hgabka\UtilsBundle\Validator\TaxValidator;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

class TaxNoValidator extends ConstraintValidator
{
    /**
     * TaxNoValidator constructor.
     */
    public function __construct(private readonly TaxValidator $taxValidator)
    {
    }

    /**
     * @throws UnexpectedTypeException
     */
    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof TaxNo) {
            throw new UnexpectedTypeException($constraint, TaxNo::class);
        }

        if (null === $value || '' === $value) {
            return;
        }

        if (!$this->taxValidator->validateTaxNo($value)) {
            $this->context->buildViolation($constraint->message)
                          ->addViolation();
        }
    }
}
