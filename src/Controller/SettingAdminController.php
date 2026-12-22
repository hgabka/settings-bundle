<?php

namespace Hgabka\SettingsBundle\Controller;

use Doctrine\Persistence\ManagerRegistry;
use Hgabka\SettingsBundle\Admin\SettingAdmin;
use Hgabka\SettingsBundle\Entity\Setting;
use Hgabka\SettingsBundle\Form\SettingsType;
use Hgabka\SettingsBundle\Helper\SettingsManager;
use Hgabka\UtilsBundle\Helper\HgabkaUtils;
use InvalidArgumentException;
use LogicException;
use Sonata\AdminBundle\Controller\CRUDController as Controller;
use Symfony\Component\DependencyInjection\Exception\ServiceCircularReferenceException;
use Symfony\Component\Form\Exception\RuntimeException;
use Symfony\Component\HttpFoundation\Exception\BadRequestException;
use Symfony\Component\HttpFoundation\Exception\SessionNotFoundException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @extends Controller<Setting>
 */
class SettingAdminController extends Controller
{
    protected ?SettingsManager $settingsManager = null;

    public function __construct(
        SettingsManager $settingsManager,
        protected HgabkaUtils $hgabkaUtils,
        protected ManagerRegistry $doctrine,
        protected TranslatorInterface $translator,
    ) {
        $this->settingsManager = $settingsManager;
    }

    /**
     * @throws InvalidArgumentException
     * @throws LogicException
     * @throws RuntimeException
     * @throws \Symfony\Component\Form\Exception\LogicException
     * @throws AccessDeniedException
     * @throws \Psr\Cache\InvalidArgumentException
     * @throws ServiceCircularReferenceException
     * @throws \RuntimeException
     */
    public function listAction(Request $request): Response
    {
        if (!$this->isGranted($this->getParameter('hg_settings.editor_role'))) {
            throw $this->createAccessDeniedException();
        }
        $manager = $this->settingsManager;

        $form = $this->createForm(SettingsType::class);

        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            if ($form->isValid()) {
                $em = $this->doctrine->getManager();

                foreach ($form->getData() as $settingId => $values) {
                    $settingId = str_replace('s-', '', $settingId);
                    $setting = $this->doctrine->getRepository(Setting::class)->find($settingId);

                    // a value given by the environment is not submitted: the stored one stays as it is
                    if (null === $setting || $manager->hasOverride($setting->getName())) {
                        continue;
                    }
                    $type = $manager->getType($setting->getType());

                    if (!$setting->isCultureAware()) {
                        if (isset($values['general_value'])) {
                            $setting->setGeneralValue($type->transformValue($values['general_value']));
                        } else {
                            $setting->setGeneralValue(null);
                        }
                    } else {
                        $manager->setValuesByCultures($setting, $values);
                    }

                    $em->persist($setting);
                }
                $em->flush();
                $manager->clearCache();
                $this->addFlash('sonata_flash_success', $this->translator->trans('hg_settings.message.settings_saved'));

                return $this->redirectToList();
            }
            $this->addFlash('sonata_flash_error', $this->translator->trans('hg_settings.message.settings_save_failed'));
        }

        $repo = $this->doctrine->getRepository(Setting::class);
        $creator = $this->isGranted($this->getParameter('hg_settings.creator_role'));
        $settings = $creator ? $repo->getSettingsOrdered($this->hgabkaUtils->getCurrentLocale()) : $repo->getVisibleSettings($this->hgabkaUtils->getCurrentLocale());

        return
            $this->render('@HgabkaSettings/SettingAdmin/list.html.twig', [
                'settings' => $settings,
                'form' => $form->createView(),
                'action' => 'list',
                'creator' => $creator,
            ]);
    }

    /**
     * @throws BadRequestException
     * @throws InvalidArgumentException
     * @throws SessionNotFoundException
     */
    public function saveCategoryAction(Request $request): Response
    {
        if ($this->admin instanceof SettingAdmin && $this->admin->hasAccess('list')) {
            $this->admin->setCategoryId($request->query->get('category'));
        }

        return new Response();
    }
}
