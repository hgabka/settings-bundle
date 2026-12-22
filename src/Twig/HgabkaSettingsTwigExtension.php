<?php

namespace Hgabka\SettingsBundle\Twig;

use Hgabka\SettingsBundle\Entity\Setting;
use Hgabka\SettingsBundle\Helper\SettingsManager;
use InvalidArgumentException;
use RuntimeException;
use Symfony\Component\DependencyInjection\Exception\ServiceCircularReferenceException;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

class HgabkaSettingsTwigExtension extends AbstractExtension
{
    public function __construct(protected readonly SettingsManager $settingManager)
    {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('get_setting', $this->getSetting(...)),
            new TwigFunction('is_setting_visible', $this->isSettingVisible(...)),
            new TwigFunction('is_setting_overridden', $this->settingManager->hasOverride(...)),
        ];
    }

    public function getFilters(): array
    {
        return [
            new TwigFilter('replace_settings', $this->replaceSettings(...), ['is_safe' => ['html']]),
        ];
    }

    /**
     * @throws InvalidArgumentException
     * @throws \Psr\Cache\InvalidArgumentException
     * @throws ServiceCircularReferenceException
     * @throws RuntimeException
     */
    public function getSetting(string $slug, ?string $locale = null): mixed
    {
        return $this->settingManager->get($slug, $locale);
    }

    /**
     * @throws InvalidArgumentException
     */
    public function isSettingVisible(Setting $setting): bool
    {
        $type = $this->settingManager->getType($setting->getType());

        return $type->isVisible();
    }

    /**
     * @throws InvalidArgumentException
     * @throws \Psr\Cache\InvalidArgumentException
     * @throws ServiceCircularReferenceException
     * @throws RuntimeException
     */
    public function replaceSettings(?string $target, string $prefix = '', string $postfix = '', ?string $locale = null): ?string
    {
        if (empty($target)) {
            return $target;
        }

        return $this->settingManager->replaceSettings($target, $prefix, $postfix, null, $locale);
    }
}
