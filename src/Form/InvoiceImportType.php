<?php

namespace App\Form;

use App\Entity\Supplier;
use App\Repository\SupplierRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\{
    CheckboxType,
    FileType
};
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;
use Symfony\Component\Validator\Constraints\NotBlank;

class InvoiceImportType extends AbstractType
{
    public function buildForm(
        FormBuilderInterface $builder,
        array $options
    ): void {
        $builder

            ->add('supplier', EntityType::class, [
                'class' => Supplier::class,
                'label' => 'Opérateur',
                'choice_label' => 'name',
                'query_builder' => fn(SupplierRepository $repository) =>
                    $repository->createQueryBuilder('s')
                        ->andWhere('UPPER(s.name) IN (:suppliers)')
                        ->setParameter('suppliers', ['%AIRTEL%', '%MTN%'])
                        ->andWhere('s.status = true')
                        ->orderBy('s.name', 'ASC'),

                'attr' => [
                    'class' => 'ui-select',
                    'data-placeholder' => 'Choisir un opérateur',
                    'data-allow-empty' => 'true',
                    'data-search' => 'true',
                ],
                'label_attr' => [
                    'class' => 'form-label',
                ],
                'constraints' => [
                    new NotBlank(['message' => "L'opérateur est obligatoire."])
                ],
            ])

            ->add('forceReplacement', CheckboxType::class, [
                'label' => 'Remplacer les données déjà importées pour cette période (si elles existent)',
                'required' => false,
                'mapped' => false,
            ])

            ->add('file', FileType::class, [
                'label' => ' ',
                'mapped' => false,
                'required' => false,

                'attr' => [
                    'class' => 'form-file',
                    'accept' => '.xlxs, .xlsx, .xlx'
                ],

                'constraints' => [
                    new NotBlank(['message' => "Le fichier est obligatoire."]),
                    new File([
                        'maxSize' => '10M',
                        'mimeTypes' => [
                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                            'application/vnd.ms-excel',
                        ],

                        'mimeTypesMessage' =>
                            'Veuillez charger un fichier Excel valide (.xlsx).',
                    ]),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver ): void {
        $resolver->setDefaults([
            'data_class' => null,
        ]);
    }
}