<?php

namespace App\Form;

use App\Entity\SimBundle;
// use App\Entity\Service;
use App\Entity\SimCard;
use App\Entity\Supplier;
// use App\Entity\Status;
use App\Enum\SimStatutEnum;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\Extension\Core\Type\{DateType, EnumType, TextareaType, TextType};
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class SimCardType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('phone', TextType::class, [
                'label' => "N° téléphone",
                'required' => false,
                'attr' => [
                    'class' => 'form-input',
                    'placeholder' => "Saisir le numéro de téléphone",
                ],
            ])
            ->add('sim_status', EnumType::class, [
                'class' => SimStatutEnum::class,
                'required' => false,
                'choice_label' => fn(SimStatutEnum $status) => $status->getLabel(),
                'attr' => [
                    'class' => 'form-select'
                ]
            ])
            ->add('activate_at', DateType::class, [
                'label' => "Date d'activation",
                'required' => false,
                'widget' => 'single_text',
                'attr' => [
                    'data-datepicker' => true
                ]
            ])
            ->add('notes', TextareaType::class, [
                'label' => 'Commentaires',
                'required' => false,
                'attr' => [
                    'class' => 'form-input',
                    'rows' => 4,
                    'placeholder' => 'Saisir un commentaire',
                ],
            ])
            ->add('simBundles', EntityType::class, [
                'class' => SimBundle::class,
                'label' => 'Forfait',
                'choice_label' => 'name',
                'multiple' => true,
                'by_reference' => false,
                'attr' => [
                    'class' => 'ui-select',
                    'data-placeholder' => 'Choisir au moins un bundle',
                    'data-allow-empty' => 'true',
                    'data-search' => 'true',
                    'data-array-format' => 'php',
                ],
            ])
            ->add('operator', EntityType::class, [
                'class' => Supplier::class,
                'label' => 'Opérateur',
                'choice_label' => 'name',
                'attr' => [
                    'class' => 'ui-select',
                    'data-placeholder' => 'Choisir un opérateur',
                    'data-allow-empty' => 'true',
                    'data-search' => 'true',
                ],
            ])
            /* ->add('status', EntityType::class, [
                'class' => Status::class,
                'choice_label' => 'label',
                'attr' => [
                    'class' => 'ui-select',
                    'data-placeholder' => 'Choisir un statut',
                    'data-allow-empty' => 'true',
                    'data-search' => 'true',
                ],
            ])
            ->add('service', EntityType::class, [
                'class' => Service::class,
                'choice_label' => 'name',
                'attr' => [
                    'class' => 'ui-select',
                    'data-placeholder' => 'Choisir un service',
                    'data-allow-empty' => 'true',
                    'data-search' => 'true',
                ],
            ]) */
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => SimCard::class,
        ]);
    }
}
