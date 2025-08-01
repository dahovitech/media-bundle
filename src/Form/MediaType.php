<?php

declare(strict_types=1);

namespace DahoviTech\MediaBundle\Form;

use DahoviTech\MediaBundle\Entity\Media;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;

class MediaType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Nom',
                'required' => true,
                'attr' => [
                    'placeholder' => 'Nom du média',
                    'class' => 'form-control'
                ]
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description',
                'required' => false,
                'attr' => [
                    'placeholder' => 'Description du média',
                    'class' => 'form-control',
                    'rows' => 3
                ]
            ])
            ->add('altText', TextType::class, [
                'label' => 'Texte alternatif',
                'required' => false,
                'help' => 'Texte alternatif pour l\'accessibilité (pour les images)',
                'attr' => [
                    'placeholder' => 'Texte alternatif',
                    'class' => 'form-control'
                ]
            ])
            ->add('isPublic', CheckboxType::class, [
                'label' => 'Public',
                'required' => false,
                'help' => 'Cochez si le média doit être accessible publiquement',
                'attr' => [
                    'class' => 'form-check-input'
                ]
            ])
            ->add('expiresAt', DateTimeType::class, [
                'label' => 'Date d\'expiration',
                'required' => false,
                'widget' => 'single_text',
                'help' => 'Date après laquelle le média sera automatiquement supprimé',
                'attr' => [
                    'class' => 'form-control'
                ]
            ]);

        if ($options['include_file']) {
            $builder->add('file', FileType::class, [
                'label' => 'Fichier',
                'required' => $options['file_required'],
                'constraints' => [
                    new File([
                        'maxSize' => '10M',
                        'mimeTypes' => [
                            'image/jpeg',
                            'image/png',
                            'image/gif',
                            'image/webp',
                            'application/pdf',
                            'text/plain',
                            'application/msword',
                            'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
                        ],
                        'mimeTypesMessage' => 'Veuillez télécharger un fichier valide (image, PDF ou document)',
                    ])
                ],
                'attr' => [
                    'class' => 'form-control',
                    'accept' => '.jpg,.jpeg,.png,.gif,.webp,.pdf,.txt,.doc,.docx'
                ]
            ]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Media::class,
            'include_file' => true,
            'file_required' => true,
        ]);

        $resolver->setAllowedTypes('include_file', 'bool');
        $resolver->setAllowedTypes('file_required', 'bool');
    }
}
