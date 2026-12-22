<?php

namespace Hgabka\SettingsBundle\Validator;

use Exception;
use Hgabka\SettingsBundle\Helper\SettingsManager;
use Psr\Cache\InvalidArgumentException;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

class SettingValidator extends ConstraintValidator
{
    public function __construct(private SettingsManager $manager)
    {
    }

    /**
     * @throws Exception
     * @throws InvalidArgumentException
     */
    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof Setting) {
            throw new UnexpectedTypeException($constraint, Setting::class);
        }

        $val = $this->manager->get($constraint->name);
        $check = match (strtoupper($constraint->comparator)) {
            '=', 'EQUALS' => $value === $val,
            '>', 'GREATER' => $value > $val,
            '<', 'LESSER' => $value < $val,
            default => throw new Exception('Invalid comparator'),
        };
        if (!$check) {
            $this->context
                ->buildViolation($constraint->message)
                ->setParameter('{{ value }}', $this->formatValue($value))
                ->setParameter('{{ comparator }}', $constraint->comparator)
                ->addViolation()
            ;
        }
    }
}
