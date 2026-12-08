<?php

namespace Hgabka\SettingsBundle\Enum;

use Hgabka\UtilsBundle\Enums\ConstantsChoiceLoader;

class SettingTypes extends ConstantsChoiceLoader
{
    public const string STR = 'str';
    public const string INT = 'int';
    public const string BOOL = 'bool';
    public const string EMAIL = 'email';
    public const string FLOAT = 'float';

    public static function getI18nPrefix(): string
    {
        return 'hg_settings.types.';
    }
}
