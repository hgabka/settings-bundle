<?php

namespace Hgabka\SettingsBundle\Validator;

use Symfony\Component\Validator\Attribute\HasNamedArguments;
use Symfony\Component\Validator\Constraint;

class Setting extends Constraint
{
    public ?string $name = null;

    public ?string $comparator = '=';

    public ?string $message = 'The value {{ value }} does not satisfy the "{{ comparator }}" comparison with the setting.';

    /**
     * Since Symfony 8 the options of a constraint are named arguments (an options array is ignored).
     */
    #[HasNamedArguments]
    public function __construct(
        ?string $name = null,
        ?string $comparator = null,
        ?string $message = null,
        ?array $groups = null,
        mixed $payload = null,
    ) {
        parent::__construct(null, $groups, $payload);

        $this->name = $name ?? $this->name;
        $this->comparator = $comparator ?? $this->comparator;
        $this->message = $message ?? $this->message;
    }

    public function validatedBy(): string
    {
        return SettingValidator::class;
    }
}
