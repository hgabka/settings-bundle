<?php

namespace Hgabka\SettingsBundle\Attribute;

use Attribute;

/**
 * A class whose properties marked with #[Setting] hold settings; it can be injected as a service.
 *
 * The name of the group is the prefix of the names of its settings ("seo" + $defaultTitle: seo_default_title),
 * an empty name means no prefix.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class SettingGroup
{
    /**
     * @param null|string $category the category of the admin the new settings of the group go under, a text or a
     *                              translation key; null: none. It only matters when a setting is created.
     */
    public function __construct(public string $name = '', public ?string $category = null)
    {
    }
}
