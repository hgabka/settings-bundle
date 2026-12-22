<?php

namespace Hgabka\SettingsBundle\Group;

use Doctrine\Bundle\DoctrineBundle\Registry;
use Doctrine\Inflector\InflectorFactory;
use Hgabka\SettingsBundle\Entity\Setting;
use Hgabka\SettingsBundle\Helper\SettingsManager;
use InvalidArgumentException;
use Symfony\Contracts\Translation\TranslatorInterface;

use function in_array;
use function is_bool;
use function is_string;

/**
 * Creates the settings of the groups that are not in the database yet. An existing setting is never changed: its
 * value, description and category belong to the admin.
 */
class SettingGroupSynchronizer
{
    /**
     * @param list<class-string> $groups
     */
    public function __construct(
        private readonly Registry $doctrine,
        private readonly SettingsManager $manager,
        private readonly array $groups,
        private readonly ?TranslatorInterface $translator = null,
    ) {
    }

    /**
     * @throws InvalidArgumentException when a setting type does not exist
     *
     * @return array{created: list<string>, mismatched: array<string, string>} the names of the new settings, and the
     *                                                                         ones whose stored type is another one
     */
    public function sync(bool $dryRun = false): array
    {
        $repository = $this->doctrine->getRepository(Setting::class);
        $em = $this->doctrine->getManager();
        $result = ['created' => [], 'mismatched' => []];

        foreach ($this->groups as $group) {
            foreach (SettingGroupMetadata::read($group) as $property) {
                $typeId = $this->typeId($property->type);
                $existing = $repository->findOneBy(['name' => $property->settingName]);
                if (null !== $existing) {
                    if ($existing->getType() !== $typeId) {
                        $result['mismatched'][$property->settingName] = sprintf('%s instead of %s', $existing->getType(), $typeId);
                    }

                    continue;
                }
                if (in_array($property->settingName, $result['created'], true)) {
                    continue;
                }

                $result['created'][] = $property->settingName;
                if (!$dryRun) {
                    $em->persist($this->createSetting($property, $typeId));
                }
            }
        }

        if (!$dryRun && $result['created']) {
            $em->flush();
            $this->manager->clearCache();
        }

        return $result;
    }

    private function createSetting(SettingProperty $property, string $typeId): Setting
    {
        $attribute = $property->attribute;
        $setting = new Setting();
        $setting->setName($property->settingName);
        $setting->setType($typeId);
        $setting->setCultureAware($attribute->cultureAware);
        $setting->setRequired($attribute->required ?? ('bool' !== $typeId && !$property->nullable));
        $setting->setEditable($attribute->editable);
        $setting->setVisible($attribute->visible);

        $value = null;
        if (null !== $property->default) {
            // a string is taken as the stored form of the value
            $value = is_string($property->default) ? $property->default : $this->manager->getType($typeId)->transformValue($property->default);
            $value = null === $value ? null : (is_bool($value) ? (string) (int) $value : (string) $value);
        }

        if (!$attribute->cultureAware) {
            $setting->setGeneralValue($value);
        }

        $inflector = InflectorFactory::create()->build();
        $description = $attribute->description ?? ucfirst(str_replace('_', ' ', $inflector->tableize($property->property)));
        foreach ($this->manager->getLocales() as $locale) {
            $translation = $setting->translate($locale);
            $translation->setDescription($this->translator?->trans($description, [], 'messages', $locale) ?? $description);
            if ($attribute->cultureAware) {
                $translation->setValue($value);
            }
        }

        return $setting;
    }

    private function typeId(string $type): string
    {
        foreach ($this->manager->getTypes() as $candidate) {
            if ($candidate->getId() === $type || $candidate instanceof $type) {
                return $candidate->getId();
            }
        }

        throw new InvalidArgumentException(sprintf('There is no setting type "%s".', $type));
    }
}
