<?php

namespace Hgabka\SettingsBundle\Group;

use Closure;
use DateTime;
use DateTimeImmutable;
use DateTimeInterface;
use Hgabka\SettingsBundle\Helper\SettingsManager;
use LogicException;
use ReflectionClass;
use ReflectionException;
use ReflectionProperty;
use stdClass;
use Symfony\Contracts\Service\ResetInterface;
use WeakMap;

/**
 * Creates the objects of the setting groups. The values are read at the first access of a property (not when the
 * object is injected: the locale of the request may not be known then).
 */
class SettingGroups implements ResetInterface
{
    /** @var WeakMap<object, null|string> the created objects with their locales */
    private WeakMap $objects;

    public function __construct(private readonly SettingsManager $manager)
    {
        $this->objects = new WeakMap();
    }

    /**
     * The services of the groups are created by this; call it for a given locale.
     *
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @throws ReflectionException
     *
     * @return T
     */
    public function create(string $class, ?string $locale = null): object
    {
        $object = new ReflectionClass($class)->newLazyGhost($this->initializer($locale));
        $this->objects[$object] = $locale;

        return $object;
    }

    /**
     * Between two requests or messages of a long running process the values are read again.
     */
    public function reset(): void
    {
        foreach ($this->objects as $object => $locale) {
            $reflection = new ReflectionClass($object);
            if (!$reflection->isUninitializedLazyObject($object)) {
                $reflection->resetAsLazyGhost($object, $this->initializer($locale));
            }
        }
    }

    private function initializer(?string $locale): Closure
    {
        return function (object $object) use ($locale): void {
            foreach (SettingGroupMetadata::read($object::class) as $property) {
                new ReflectionProperty($object, $property->property)->setValue($object, $this->value($property, $locale));
            }
        };
    }

    private function value(SettingProperty $property, ?string $locale): mixed
    {
        $missing = new stdClass();
        $value = $this->manager->get($property->settingName, $locale, $missing);

        // no such setting (yet), or nothing is in it
        if ($missing === $value || null === $value || ('' === $value && 'string' !== $property->phpType)) {
            $value = $missing === $value || !$property->nullable ? $property->default : null;
        }

        if (null === $value) {
            return $property->nullable ? null : match ($property->phpType) {
                'string' => '',
                'int' => 0,
                'float' => 0.0,
                'bool' => false,
                'array' => [],
                default => throw new LogicException(sprintf('The setting "%s" has no value and no default.', $property->settingName)),
            };
        }

        return match (true) {
            'string' === $property->phpType => (string) $value,
            'int' === $property->phpType => (int) $value,
            'float' === $property->phpType => (float) $value,
            'bool' === $property->phpType => (bool) $value,
            DateTimeImmutable::class === $property->phpType && $value instanceof DateTimeInterface => DateTimeImmutable::createFromInterface($value),
            DateTime::class === $property->phpType && $value instanceof DateTimeInterface => DateTime::createFromInterface($value),
            default => $value,
        };
    }
}
