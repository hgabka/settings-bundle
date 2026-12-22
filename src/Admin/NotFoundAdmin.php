<?php

namespace Hgabka\SettingsBundle\Admin;

use Hgabka\SettingsBundle\Entity\NotFound;
use LogicException;
use Sonata\AdminBundle\Admin\AbstractAdmin;
use Sonata\AdminBundle\Datagrid\DatagridInterface;
use Sonata\AdminBundle\Datagrid\DatagridMapper;
use Sonata\AdminBundle\Datagrid\ListMapper;
use Sonata\AdminBundle\Route\RouteCollectionInterface;

/**
 * The missing addresses: they can be redirected or deleted.
 *
 * @extends AbstractAdmin<NotFound>
 */
class NotFoundAdmin extends AbstractAdmin
{
    protected function configureRoutes(RouteCollectionInterface $collection): void
    {
        $collection->remove('create')->remove('edit')->remove('show')->remove('export');
    }

    protected function configureDefaultSortValues(array &$sortValues): void
    {
        $sortValues[DatagridInterface::SORT_BY] = 'lastSeenAt';
        $sortValues[DatagridInterface::SORT_ORDER] = 'DESC';
    }

    /**
     * @throws LogicException
     */
    protected function configureListFields(ListMapper $list): void
    {
        $list
            ->add('path', null, ['label' => 'hg_settings.not_found.label.path'])
            ->add('domain', null, ['label' => 'hg_settings.not_found.label.domain'])
            ->add('hits', null, ['label' => 'hg_settings.not_found.label.hits'])
            ->add('lastSeenAt', null, ['label' => 'hg_settings.not_found.label.last_seen', 'format' => 'Y-m-d H:i'])
            ->add('referer', null, ['label' => 'hg_settings.not_found.label.referer', 'sortable' => false])
            ->add(ListMapper::NAME_ACTIONS, null, [
                'actions' => [
                    'redirect' => ['template' => '@HgabkaSettings/NotFoundAdmin/list__action_redirect.html.twig'],
                    'delete' => [],
                ],
            ])
        ;
    }

    /**
     * @throws LogicException
     */
    protected function configureDatagridFilters(DatagridMapper $filter): void
    {
        $filter
            ->add('path', null, ['label' => 'hg_settings.not_found.label.path'])
            ->add('domain', null, ['label' => 'hg_settings.not_found.label.domain'])
        ;
    }
}
