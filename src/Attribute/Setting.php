<?php

namespace Hgabka\SettingsBundle\Attribute;

use Attribute;

/**
 * A setting of a setting group.
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final readonly class Setting
{
    /**
     * @param null|string $type        id or class of the setting type; null: from the type of the property
     * @param mixed       $default     the value of a new setting; null: the default value of the property
     * @param null|string $description shown in the admin, a text or a translation key; null: from the name of the property
     * @param null|string $name        the whole name of the setting; null: group name + property name
     * @param null|bool   $required    null: required unless it is a bool or the property is nullable
     */
    public function __construct(
        public ?string $type = null,
        public mixed $default = null,
        public ?string $description = null,
        public ?string $name = null,
        public bool $cultureAware = false,
        public ?bool $required = null,
        public bool $editable = true,
        public bool $visible = true,
    ) {
    }
}
