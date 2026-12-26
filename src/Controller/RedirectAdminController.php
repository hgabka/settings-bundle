<?php

namespace Hgabka\SettingsBundle\Controller;

use Doctrine\ORM\Exception\ORMException;
use Hgabka\SettingsBundle\Entity\Redirect;
use Hgabka\SettingsBundle\Form\RedirectImportType;
use Hgabka\SettingsBundle\Import\RedirectFileReader;
use Hgabka\SettingsBundle\Import\RedirectImporter;
use InvalidArgumentException;
use Sonata\AdminBundle\Controller\CRUDController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/**
 * @extends CRUDController<Redirect>
 */
class RedirectAdminController extends CRUDController
{
    public function __construct(
        private readonly RedirectFileReader $reader,
        private readonly RedirectImporter $importer,
    ) {
    }

    /**
     * @throws AccessDeniedException
     * @throws ORMException
     */
    public function importAction(Request $request): Response
    {
        $this->admin->checkAccess('create');

        $form = $this->createForm(RedirectImportType::class);
        $form->handleRequest($request);
        $result = null;

        if ($form->isSubmitted() && $form->isValid()) {
            $overwrite = (bool) $form->get('overwrite')->getData();
            if ($overwrite) {
                $this->admin->checkAccess('edit');
            }

            /** @var UploadedFile $file */
            $file = $form->get('file')->getData();

            try {
                // the temporary file has no extension, the uploaded name tells the format
                $rows = $this->reader->read($file->getPathname(), $file->getClientOriginalExtension());
                $result = $this->importer->import($rows, $overwrite);
            } catch (InvalidArgumentException $exception) {
                $this->addFlash('sonata_flash_error', $this->trans($exception->getMessage(), [], 'messages'));
            }
        }

        return $this->renderWithExtraParams('@HgabkaSettings/RedirectAdmin/import.html.twig', [
            'action' => 'import',
            'form' => $form->createView(),
            'result' => $result,
        ]);
    }
}
