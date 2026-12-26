<?php

namespace Hgabka\SettingsBundle\Form;

use Hgabka\SettingsBundle\Import\RedirectFileReader;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;
use Symfony\Component\Validator\Constraints\NotNull;

/**
 * The upload of the redirects.
 */
class RedirectImportType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $extensions = RedirectFileReader::isXlsxSupported() ? ['csv', 'xlsx'] : ['csv'];

        $builder
            ->add('file', FileType::class, [
                'label' => 'hg_settings.redirect_import.file',
                'attr' => ['accept' => '.' . implode(',.', $extensions)],
                'constraints' => [
                    new NotNull(),
                    // by the name only: the type guessed from the content of a CSV or XLSX is not reliable
                    new File(maxSize: '5M', extensions: array_fill_keys($extensions, [])),
                ],
            ])
            ->add('overwrite', CheckboxType::class, [
                'label' => 'hg_settings.redirect_import.overwrite',
                'required' => false,
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['csrf_token_id' => 'hg_settings_redirect_import', 'translation_domain' => 'messages']);
    }
}
