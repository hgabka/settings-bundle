<?php

namespace Hgabka\SettingsBundle\Group;

use DateTimeInterface;
use Doctrine\Inflector\InflectorFactory;
use Hgabka\SettingsBundle\Attribute\Setting;
use Hgabka\SettingsBundle\Attribute\SettingGroup;
use LogicException;
use ReflectionClass;
use ReflectionException;
use ReflectionNamedType;

/**
 * Reads the attributes of the setting groups.
 */
final class SettingGroupMetadata
{
    private const array TYPES_BY_PHP_TYPE = ['string' => 'string', 'int' => 'integer', 'float' => 'number', 'bool' => 'bool'];

    /**
     * @param class-string $class
     *
     * @throws LogicException      when the class has no #[SettingGroup] attribute
     * @throws ReflectionException
     */
    public static function group(string $class): SettingGroup
    {
        $group = (new ReflectionClass($class)->getAttributes(SettingGroup::class)[0] ?? null)?->newInstance();

        return $group ?? throw new LogicException(sprintf('The class "%s" has no #[SettingGroup] attribute.', $class));
    }

    /**
     * @param class-string $class
     *
     * @throws LogicException      when the class can not be a setting group
     * @throws ReflectionException
     *
     * @return list<SettingProperty>
     */
    public static function read(string $class): array
    {
        $reflection = new ReflectionClass($class);
        $group = self::group($class);

        $inflector = InflectorFactory::create()->build();
        $properties = [];
        foreach ($reflection->getProperties() as $property) {
            $attribute = ($property->getAttributes(Setting::class)[0] ?? null)?->newInstance();
            if (null === $attribute) {
                continue;
            }

            $where = $class . '::$' . $property->getName();
            // the values are written after the object is created, and written again when it is reset
            if ($property->isStatic() || $property->isReadOnly() || $property->isPromoted()) {
                throw new LogicException(sprintf('The setting "%s" must be a plain property: not static, readonly or promoted.', $where));
            }

            $type = $property->getType();
            $phpType = $type instanceof ReflectionNamedType ? $type->getName() : null;
            $settingType = $attribute->type ?? self::TYPES_BY_PHP_TYPE[$phpType] ?? null;
            if (null === $settingType && null !== $phpType && is_a($phpType, DateTimeInterface::class, true)) {
                $settingType = 'datetime';
            }
            if (null === $settingType) {
                throw new LogicException(sprintf('Give the type of the setting "%s": it can not be told from the type of the property.', $where));
            }

            $name = $attribute->name ?? ltrim($group->name . '_' . $inflector->tableize($property->getName()), '_');
            $properties[] = new SettingProperty(
                $property->getName(),
                $name,
                $settingType,
                $phpType,
                $type?->allowsNull() ?? true,
                $attribute->default ?? ($property->hasDefaultValue() ? $property->getDefaultValue() : null),
                $attribute,
            );
        }

        return $properties;
    }
}
