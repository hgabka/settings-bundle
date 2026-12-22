<?php

namespace Hgabka\SettingsBundle\Attribute;

use Attribute;

/**
 * A class whose properties marked with #[Setting] hold settings; it can be injected as a service.
 *
 * The name of the group is the prefix of the names of its settings ("seo" + $defaultTitle: seo_default_title),
 * an empty name means no prefix. It has nothing to do with the categories of the admin.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class SettingGroup
{
    public function __construct(public string $name = '')
    {
    }
}
