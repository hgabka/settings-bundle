<?php

namespace Hgabka\SettingsBundle\Model;

use Hgabka\UtilsBundle\Form\WysiwygType;

class WysiwygSettingType extends AbstractSettingType
{
    public function getId(): string
    {
        return 'wysiwyg';
    }

    public function getPriority(): int
    {
        return 1;
    }

    public function getFormType(): string
    {
        return WysiwygType::class;
    }
}
