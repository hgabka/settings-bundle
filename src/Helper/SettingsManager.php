<?php

namespace Hgabka\SettingsBundle\Helper;

use Doctrine\Bundle\DoctrineBundle\Registry;
use Doctrine\Inflector\InflectorFactory;
use Exception;
use Hgabka\SettingsBundle\Entity\Setting;
use Hgabka\SettingsBundle\Model\SettingTypeInterface;
use Hgabka\UtilsBundle\Helper\HgabkaUtils;
use InvalidArgumentException;
use Psr\Cache\CacheItemInterface;
use Psr\Cache\CacheItemPoolInterface;
use RuntimeException;
use Symfony\Component\DependencyInjection\Exception\ParameterNotFoundException;
use Symfony\Component\DependencyInjection\Exception\ServiceCircularReferenceException;
use Symfony\Component\Validator\Constraint;
use Symfony\Contracts\Service\ResetInterface;

use function array_key_exists;

use const PHP_INT_MAX;

/**
 * Class SettingsManager.
 */
class SettingsManager implements ResetInterface
{
    public const string CACHE_KEY = 'systemsettings';

    /** @var null|array<string, array{type: null|string, value: array<string, mixed>}> */
    protected ?array $settings = null;

    /** @var array<int|string, SettingTypeInterface> the types by their aliases */
    protected array $types = [];

    /** @var array<string, array<string, mixed>> */
    protected array $cachedValues = [];

    /**
     * SettingsManager constructor.
     */
    /**
     * @param CacheItemPoolInterface $cache     the pool of the settings (hgabka_settings.cache.pool); the manager owns only its own key in it
     * @param null|int               $cacheTtl  lifetime of the cached settings in seconds, null: until they are cleared
     * @param array<string, mixed>   $overrides values given by the environment (hgabka_settings.overrides), null: not overridden
     */
    public function __construct(
        protected readonly Registry $doctrine,
        protected readonly HgabkaUtils $utils,
        protected readonly CacheItemPoolInterface $cache,
        protected readonly ?int $cacheTtl = null,
        protected readonly array $overrides = [],
    ) {
    }

    /**
     * Magic method a getter cuccoknak.
     *
     * @throws Exception
     */
    /**
     * @param list<mixed> $arguments
     *
     * @throws Exception
     * @throws \Psr\Cache\InvalidArgumentException
     */
    public function __call(string $method, array $arguments): mixed
    {
        if (!str_starts_with($method, 'get')) {
            throw new Exception('Ismeretlen, vagy nem elerheto metodus: ' . self::class . '::' . $method);
        }
        $property = substr($method, 3);
        $setting = InflectorFactory::create()->build()->tableize($property);

        return $this->get($setting);
    }

    /**
     * Drops what was read into memory: between two requests or messages of a long running process.
     */
    public function reset(): void
    {
        $this->settings = null;
        $this->cachedValues = [];
    }

    /**
     * Az összes beállítás lekérdezése a cache-ből.
     *
     * @throws \Psr\Cache\InvalidArgumentException
     * @throws ParameterNotFoundException
     * @throws RuntimeException
     *
     * @return array<string, mixed>
     */
    public function getCacheData(): array
    {
        if (!$this->cache->hasItem(self::CACHE_KEY)) {
            return $this->regenerateCache();
        }

        return $this->cache->getItem(self::CACHE_KEY)->get() ?? [];
    }

    /**
     * Beállítás hozzáadása a cache-hez.
     *
     * @throws \Psr\Cache\InvalidArgumentException
     * @throws ParameterNotFoundException
     * @throws RuntimeException
     */
    public function addSettingToCache(Setting $setting): bool
    {
        $this->reset();

        if ($this->cache->hasItem(self::CACHE_KEY)) {
            $item = $this->cache->getItem(self::CACHE_KEY);

            $data = $item->get() ?? [];
            $data[$setting->getName()] = $this->convertToCache($setting);

            return $this->store($item, $data);
        }

        return true;
    }

    /**
     * Beállítás törlése a cache-ből.
     *
     * @throws \Psr\Cache\InvalidArgumentException
     */
    public function removeFromCache(?string $name): bool
    {
        $this->reset();

        if ($this->cache->hasItem(self::CACHE_KEY)) {
            $item = $this->cache->getItem(self::CACHE_KEY);
            $data = $item->get() ?? [];
            if (array_key_exists($name, $data)) {
                unset($data[$name]);
            }

            return $this->store($item, $data);
        }

        return true;
    }

    /**
     * @throws \Psr\Cache\InvalidArgumentException
     */
    public function clearCache(): void
    {
        // only the key of the settings: the pool can be shared with other caches
        $this->cache->deleteItem(self::CACHE_KEY);
        $this->reset();
    }

    /**
     * @throws \Psr\Cache\InvalidArgumentException
     * @throws ParameterNotFoundException
     * @throws RuntimeException
     *
     * @return array<string, array{type: null|string, value: array<string, mixed>}>
     */
    public function regenerateCache(): array
    {
        $this->clearCache();
        $data = [];
        foreach ($this->doctrine->getRepository(Setting::class)->findAll() as $setting) {
            $data[$setting->getName()] = $this->convertToCache($setting);
        }

        $this->store($this->cache->getItem(self::CACHE_KEY), $data);

        return $data;
    }

    /**
     * Is the value of the setting given by the environment?
     */
    public function hasOverride(string $name): bool
    {
        return isset($this->overrides[$name]);
    }

    /**
     * The values given by the environment, as they are: they do not go through the setting types.
     *
     * @return array<string, mixed>
     */
    public function getOverrides(): array
    {
        return array_filter($this->overrides, static fn (mixed $value): bool => null !== $value);
    }

    /**
     * @param mixed $defaultValue what is returned when there is no setting with the name
     *
     * @throws InvalidArgumentException
     * @throws \Psr\Cache\InvalidArgumentException
     * @throws ServiceCircularReferenceException
     * @throws RuntimeException
     */
    public function get(string $name, ?string $locale = null, mixed $defaultValue = null): mixed
    {
        // the override wins without touching the cache, so a changed environment needs no cache clear
        if ($this->hasOverride($name)) {
            return $this->overrides[$name];
        }

        if (empty($this->settings)) {
            $this->settings = $this->getCacheData();
        }

        if (array_key_exists($name, $this->settings)) {
            $locale = $this->utils->getCurrentLocale($locale);

            $data = $this->settings[$name];
            $type = $this->getType($data['type']);

            return $type->reverseTransformValue($data['value'][$locale]);
        }

        return $defaultValue;
    }

    /**
     * @throws ParameterNotFoundException
     *
     * @return array<string>
     */
    public function getLocales(): array
    {
        return $this->utils->getAvailableLocales();
    }

    public function addType(SettingTypeInterface $type, string $alias): void
    {
        $this->types[$alias] = $type;
        uasort($this->types, static function (SettingTypeInterface $type1, SettingTypeInterface $type2): int {
            $p1 = null === $type1->getPriority() ? PHP_INT_MAX : $type1->getPriority();
            $p2 = null === $type2->getPriority() ? PHP_INT_MAX : $type2->getPriority();

            return $p1 <=> $p2;
        });
    }

    /**
     * @return array<int|string, SettingTypeInterface>
     */
    public function getTypes(): array
    {
        return $this->types;
    }

    /**
     * @return array<string, string>
     */
    public function getTypeChoices(): array
    {
        $res = [];
        foreach ($this->types as $type) {
            if ($type->isVisible()) {
                $res[$type->getName()] = $type->getId();
            }
        }

        return $res;
    }

    /**
     * @throws InvalidArgumentException when the id is empty or no type has it
     */
    public function getType(?string $typeId): SettingTypeInterface
    {
        if (empty($typeId)) {
            throw new InvalidArgumentException('Empty setting type id');
        }

        foreach ($this->types as $type) {
            if ($type->getId() === $typeId) {
                return $type;
            }
        }

        throw new InvalidArgumentException(sprintf('The setting type with id "%s" does not exist. To create the type create a class that implements %s with the getId method returning this id', $typeId, SettingTypeInterface::class));
    }

    /**
     * @param array<string, mixed> $values
     *
     * @throws InvalidArgumentException
     * @throws RuntimeException
     */
    public function setValuesByCultures(Setting $setting, array $values): void
    {
        $type = $this->getType($setting->getType());
        foreach ($this->getLocales() as $locale) {
            $setting->translate($locale)->setValue($values[$locale] ? $type->transformValue($values[$locale]) : null);
        }
    }

    /**
     * @param array<string, mixed>              $options
     * @param null|array<Constraint>|Constraint $constraints
     */
    public function addConstraints(array &$options, array|Constraint|null $constraints, bool $setUnique = true): void
    {
        if (empty($constraints)) {
            return;
        }

        if ($constraints instanceof Constraint) {
            $constraints = [$constraints];
        }

        if (!isset($options['constraints'])) {
            $options['constraints'] = [];
        }

        if (!$setUnique) {
            $options['constraints'] = array_merge($options['constraints'], $constraints);

            return;
        }

        foreach ($constraints as $constraint) {
            $this->removeConstraint($options, $constraint);
            $options['constraints'][] = $constraint;
        }
    }

    /**
     * @param array<string, mixed> $options
     */
    public function removeConstraint(array &$options, Constraint $constraint): void
    {
        if (empty($options['constraints'])) {
            return;
        }
        $cc = $constraint::class;
        foreach ($options['constraints'] as $k => $c) {
            if ($c::class === $cc) {
                unset($options['constraints'][$k]);
            }
        }
        $options['constraints'] = array_values($options['constraints']);
    }

    /**
     * @throws InvalidArgumentException
     * @throws \Psr\Cache\InvalidArgumentException
     * @throws ServiceCircularReferenceException
     * @throws RuntimeException
     *
     * @return array<string, mixed>
     */
    public function getValues(?string $locale = null): array
    {
        $locale = $this->utils->getCurrentLocale($locale);
        if (!array_key_exists($locale, $this->cachedValues)) {
            $cacheData = $this->getCacheData();
            $this->cachedValues[$locale] = [];

            if (!empty($cacheData)) {
                foreach ($cacheData as $name => $data) {
                    $type = $this->getType($data['type']);

                    $this->cachedValues[$locale][$name] = $type->reverseTransformValue($data['value'][$locale]);
                }
            }
        }

        return array_replace($this->cachedValues[$locale], $this->getOverrides());
    }

    /**
     * @throws InvalidArgumentException
     * @throws \Psr\Cache\InvalidArgumentException
     * @throws ServiceCircularReferenceException
     * @throws RuntimeException
     */
    public function replaceSettings(string $target, string $prefix = '', string $postfix = '', ?callable $callable = null, ?string $locale = null): string
    {
        $pairs = [];
        foreach ($this->getValues($locale) as $name => $value) {
            if (is_callable($callable)) {
                $value = $callable($value, $name);
            }

            if (is_scalar($value) && !is_bool($value)) {
                $pairs[$prefix . $name . $postfix] = (string) $value;
            }
        }

        return strtr($target, $pairs);
    }

    /**
     * @param array<string, array{type: null|string, value: array<string, mixed>}> $data
     */
    protected function store(CacheItemInterface $item, array $data): bool
    {
        $item->set($data);
        if (null !== $this->cacheTtl) {
            $item->expiresAfter($this->cacheTtl);
        }

        return $this->cache->save($item);
    }

    /**
     * @throws ParameterNotFoundException
     * @throws RuntimeException
     *
     * @return array{value: array<string, mixed>, type: null|string}
     */
    protected function convertToCache(Setting $setting): array
    {
        $res = ['value' => [], 'type' => $setting->getType()];
        foreach ($this->getLocales() as $locale) {
            if ($setting->isCultureAware()) {
                $res['value'][$locale] = $setting->getValue($locale);
            } else {
                $res['value'][$locale] = $setting->getGeneralValue();
            }
        }

        return $res;
    }
}
