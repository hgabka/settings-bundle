<?php

namespace Hgabka\SettingsBundle\Admin;

use A2lix\TranslationFormBundle\Form\Type\TranslationsType;
use Doctrine\Persistence\ManagerRegistry;
use Hgabka\SettingsBundle\Entity\Setting;
use Hgabka\SettingsBundle\Entity\SettingCategory;
use Hgabka\SettingsBundle\Helper\SettingsManager;
use Psr\Cache\InvalidArgumentException;
use Sonata\AdminBundle\Admin\AbstractAdmin;
use Sonata\AdminBundle\Form\FormMapper;
use Sonata\AdminBundle\Route\RouteCollectionInterface;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Exception\ParameterNotFoundException;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\HttpFoundation\Exception\SessionNotFoundException;
use Symfony\Component\Validator\Constraints\NotBlank;

use function count;

/**
 * @extends AbstractAdmin<Setting>
 */
class SettingAdmin extends AbstractAdmin
{
    public const string CATEGORY_SESSION_KEY = 'hg_settings.category';

    /** @var null|list<SettingCategory> */
    protected ?array $categories = null;

    protected ?Security $security = null;

    /** @var string * */
    protected ?string $editorRole = null;

    /** @var string * */
    protected ?string $creatorRole = null;

    private bool $showSearch = false;

    private ?SettingsManager $manager = null;

    private ?ManagerRegistry $doctrine = null;

    public function setManager(SettingsManager $manager): void
    {
        $this->manager = $manager;
    }

    public function setDoctrine(ManagerRegistry $doctrine): void
    {
        $this->doctrine = $doctrine;
    }

    public function setSecurity(Security $security): self
    {
        $this->security = $security;

        return $this;
    }

    public function setEditorRole(?string $editorRole): self
    {
        $this->editorRole = $editorRole;

        return $this;
    }

    public function setCreatorRole(?string $creatorRole): self
    {
        $this->creatorRole = $creatorRole;

        return $this;
    }

    public function setShowSearch(bool $showSearch): self
    {
        $this->showSearch = $showSearch;

        return $this;
    }

    public function isSearchShown(): bool
    {
        return $this->showSearch;
    }

    /**
     * @throws InvalidArgumentException
     */
    public function postUpdate(object $object): void
    {
        $this->manager->clearCache();
    }

    /**
     * @throws InvalidArgumentException
     */
    public function postPersist(object $object): void
    {
        $this->manager->clearCache();
    }

    /**
     * @throws InvalidArgumentException
     */
    public function postRemove(object $object): void
    {
        $this->manager->clearCache();
    }

    public function getModelName(): string
    {
        return 'hg_settings.admin.model_name';
    }

    /**
     * @return list<SettingCategory>
     */
    public function getCategories(): array
    {
        if (null === $this->categories) {
            /** @var list<SettingCategory> $categories */
            $categories = $this
                ->doctrine
                ->getRepository(SettingCategory::class)
                ->createQueryBuilder('c')
                ->orderBy('c.position')
                ->getQuery()
                ->getResult()
            ;
            $this->categories = $categories;
        }

        return $this->categories;
    }

    public function useCategories(): bool
    {
        return count($this->getCategories()) > 0;
    }

    /**
     * @throws SessionNotFoundException
     */
    public function getActiveCategoryId(): int|string|null
    {
        if (!$this->useCategories()) {
            return null;
        }

        $key = static::CATEGORY_SESSION_KEY;

        $session = $this->getRequest()->getSession();

        return $session->get($key, null);
    }

    /**
     * @throws SessionNotFoundException
     */
    public function setCategoryId(int|string|null $categoryId): void
    {
        $key = static::CATEGORY_SESSION_KEY;

        $session = $this->getRequest()->getSession();

        if ('all' === $categoryId || null === $categoryId) {
            $session->remove($key);
        } else {
            $session->set($key, $categoryId);
        }
    }

    /**
     * @param array<string, array<string, mixed>> $actions
     *
     * @return array<string, array<string, mixed>>
     */
    protected function configureDashboardActions(array $actions): array
    {
        $actions = [];

        if ($this->security->isGranted($this->creatorRole)) {
            $actions['create'] = [
                'label' => 'link_add',
                'translation_domain' => 'SonataAdminBundle',
                'template' => $this->getTemplateRegistry()->getTemplate('action_create'),
                'url' => $this->generateUrl('create'),
                'icon' => 'fas fa-plus-circle',
            ];
        }

        if ($this->security->isGranted($this->editorRole)) {
            $actions['list'] = [
                'label' => 'link_list',
                'translation_domain' => 'SonataAdminBundle',
                'url' => $this->generateUrl('list'),
                'icon' => 'fas fa-list',
            ];
        }

        return $actions;
    }

    protected function configureRoutes(RouteCollectionInterface $collection): void
    {
        $collection->add('saveCategory', '/saveCategory');
    }

    protected function configureBatchActions(array $actions): array
    {
        return [];
    }

    /**
     * @throws ParameterNotFoundException
     */
    protected function configureFormFields(FormMapper $form): void
    {
        $form
            ->add('name', null, ['label' => 'hg_settings.label.name'])
        ;

        if ($this->useCategories()) {
            $form
                ->add('category', EntityType::class, [
                    'label' => 'hg_settings.label.category',
                    'placeholder' => '',
                    'required' => true,
                    'constraints' => new NotBlank(),
                    'class' => SettingCategory::class,
                    'choice_label' => function ($category) {
                        return $category->getName($this->getRequest()->getLocale());
                    },
                ])
            ;
        }
        $form
            ->add('type', ChoiceType::class, [
                'label' => 'hg_settings.label.type',
                'choices' => $this->manager->getTypeChoices(),
            ])
            ->add('culture_aware', CheckboxType::class, ['required' => false, 'label' => 'hg_settings.label.culture_aware'])
            ->add('required', CheckboxType::class, [
                'required' => false,
                'label' => 'hg_settings.label.required',
            ])
            ->add('editable', CheckboxType::class, [
                'required' => false,
                'label' => 'hg_settings.label.editable',
            ])
            ->add('visible', CheckboxType::class, [
                'required' => false,
                'label' => 'hg_settings.label.visible',
            ])
            ->add('translations', TranslationsType::class, [
                'label' => false,
                'translatable_class' => Setting::class,
                'enabled_locales' => $this->manager->getLocales(),
                'required' => false,
                'children_excluded' => '*',
                'children' => [
                    'description' => [
                        'label' => 'hg_settings.label.description',
                        'required' => false,
                        'child_type' => TextareaType::class,
                    ],
                    'value' => [
                        'child_type' => HiddenType::class,
                        'required' => false,
                    ],
                ],
            ])
        ;
    }
}
