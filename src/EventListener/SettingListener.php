<?php

namespace Hgabka\SettingsBundle\EventListener;

use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\PostPersistEventArgs;
use Doctrine\ORM\Event\PostUpdateEventArgs;
use Doctrine\ORM\Event\PreRemoveEventArgs;
use Doctrine\ORM\Events;
use Hgabka\SettingsBundle\Entity\Setting;
use Hgabka\SettingsBundle\Helper\SettingsManager;
use Psr\Cache\InvalidArgumentException;
use RuntimeException;
use Symfony\Component\DependencyInjection\Exception\ParameterNotFoundException;

/**
 * Class SettingSubscriber.
 */
#[AsDoctrineListener(event: Events::postUpdate)]
#[AsDoctrineListener(event: Events::postPersist)]
#[AsDoctrineListener(event: Events::preRemove)]
readonly class SettingListener
{
    /**
     * SettingListener constructor.
     */
    public function __construct(private SettingsManager $settingsManager)
    {
    }

    /**
     * @throws InvalidArgumentException
     * @throws ParameterNotFoundException
     * @throws RuntimeException
     */
    public function postPersist(PostPersistEventArgs $args): void
    {
        $object = $args->getObject();
        if (!$object instanceof Setting) {
            return;
        }
        $this->settingsManager->addSettingToCache($object);
    }

    /**
     * @throws InvalidArgumentException
     */
    public function preRemove(PreRemoveEventArgs $args): void
    {
        $object = $args->getObject();
        if (!$object instanceof Setting) {
            return;
        }
        $this->settingsManager->removeFromCache($object->getName());
    }

    /**
     * @throws InvalidArgumentException
     * @throws ParameterNotFoundException
     * @throws RuntimeException
     */
    public function postUpdate(PostUpdateEventArgs $args): void
    {
        $object = $args->getObject();
        if (!$object instanceof Setting) {
            return;
        }
        $this->settingsManager->addSettingToCache($object);
    }
}
