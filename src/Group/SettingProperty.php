<?php

namespace Hgabka\SettingsBundle\Group;

use Hgabka\SettingsBundle\Attribute\Setting;

/**
 * A property of a setting group with everything known about its setting.
 */
final readonly class SettingProperty
{
    /**
     * @param string      $settingName name of the setting in the database
     * @param string      $type        id or class of the setting type
     * @param null|string $phpType     type of the property
     */
    public function __construct(
        public string $property,
        public string $settingName,
        public string $type,
        public ?string $phpType,
        public bool $nullable,
        public mixed $default,
        public Setting $attribute,
    ) {
    }
}
