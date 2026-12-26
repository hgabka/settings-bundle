<?php

namespace Hgabka\SettingsBundle\Admin;

use Hgabka\SettingsBundle\Entity\NotFound;
use Hgabka\SettingsBundle\Entity\Redirect;
use LogicException;
use Sonata\AdminBundle\Admin\AbstractAdmin;
use Sonata\AdminBundle\Datagrid\DatagridMapper;
use Sonata\AdminBundle\Datagrid\ListMapper;
use Sonata\AdminBundle\Form\FormMapper;
use Sonata\AdminBundle\Route\RouteCollectionInterface;
use Sonata\DoctrineORMAdminBundle\Model\ModelManager;
use Symfony\Component\HttpFoundation\Exception\BadRequestException;
use Symfony\Component\Validator\Constraints\NotBlank;

/**
 * @extends AbstractAdmin<Redirect>
 */
class RedirectAdmin extends AbstractAdmin
{
    /**
     * @throws LogicException
     */
    public function configureListFields(ListMapper $list): void
    {
        $list
            ->add('domain', null, [
                'label' => 'hg_settings.redirect.label.domain',
                'sortable' => false,
            ])
            ->add('origin', null, [
                'label' => 'hg_settings.redirect.label.origin',
                'sortable' => false,
            ])
            ->add('target', null, [
                'label' => 'hg_settings.redirect.label.target',
                'sortable' => false,
            ])
            ->add('permanent', null, [
                'label' => 'hg_settings.redirect.label.permanent',
                'sortable' => false,
            ])
            ->add('automatic', null, [
                'label' => 'hg_settings.redirect.label.automatic',
                'sortable' => false,
            ])
            ->add(ListMapper::NAME_ACTIONS, null, [
                'actions' => [
                    'edit' => [],
                    'delete' => [],
                ],
            ])
        ;
    }

    /**
     * @throws LogicException
     */
    public function configureDatagridFilters(DatagridMapper $filter): void
    {
        $filter
            ->add('origin', null, [
                'label' => 'hg_settings.redirect.label.origin',
            ])
            ->add('target', null, [
                'label' => 'hg_settings.redirect.label.target',
            ])
            ->add('permanent', null, [
                'label' => 'hg_settings.redirect.label.permanent',
            ])
        ;
    }

    /**
     * "Redirect" of the missing addresses opens the form with the origin filled in.
     *
     * @throws BadRequestException
     */
    protected function alterNewInstance(object $object): void
    {
        $origin = $this->hasRequest() ? $this->getRequest()->query->get('origin') : null;
        if (null !== $origin && str_starts_with($origin, '/')) {
            $object->setOrigin($origin);
        }
    }

    /**
     * The address is not missing any more.
     */
    protected function postPersist(object $object): void
    {
        $modelManager = $this->getModelManager();
        if (!$modelManager instanceof ModelManager) {
            return;
        }

        $modelManager->getEntityManager(NotFound::class)
            ->createQuery('DELETE FROM ' . NotFound::class . ' n WHERE n.path = :path')
            ->execute(['path' => '/' . ltrim((string) $object->getOrigin(), '/')]);
    }

    /**
     * A redirect an editor saved is theirs: the system does not touch it any more.
     */
    protected function preUpdate(object $object): void
    {
        $object->setAutomatic(false);
    }

    /**
     * The columns the import reads back, named the same in every language.
     */
    protected function configureExportFields(): array
    {
        return [
            'domain' => 'domain',
            'origin' => 'origin',
            'target' => 'target',
            'permanent' => 'exportPermanent',
            'automatic' => 'exportAutomatic',
        ];
    }

    protected function configureRoutes(RouteCollectionInterface $collection): void
    {
        $collection->add('import');
    }

    protected function configureActionButtons(array $buttonList, string $action, ?object $object = null): array
    {
        if ('list' === $action && $this->hasAccess('create')) {
            $buttonList['import'] = ['template' => '@HgabkaSettings/RedirectAdmin/import_button.html.twig'];
        }

        return $buttonList;
    }

    protected function configureBatchActions(array $actions): array
    {
        return [];
    }

    protected function configureFormFields(FormMapper $form): void
    {
        $form
            ->add('domain', null, [
                'label' => 'hg_settings.redirect.label.domain',
                'help' => 'hg_settings.redirect.help.domain',
                'required' => false,
            ])
            ->add('origin', null, [
                'label' => 'hg_settings.redirect.label.origin',
                'required' => true,
                'constraints' => new NotBlank(),
            ])
            ->add('target', null, [
                'label' => 'hg_settings.redirect.label.target',
                'required' => true,
                'constraints' => new NotBlank(),
            ])
            ->add('permanent', null, [
                'label' => 'hg_settings.redirect.label.permanent',
                'required' => false,
            ])
        ;
    }
}
