<?php

namespace App\Form;

use App\Entity\SimBundle;
use App\Entity\Supplier;
use App\Enum\PackageType;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class SimBundleType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Nom',
                'required' => false,
                'attr' => [
                    'class' => 'form-input',
                    'placeholder' => "Entrez le nom du type d'offre",
                ],
            ])
            ->add('type', ChoiceType::class, [
                'label' => 'Type de forfait',
                'choices' => PackageType::cases(),
                'choice_label' => fn(PackageType $choice): string => $choice->label(),
                'choice_value' => fn(?PackageType $choice): ?string => $choice?->value,
                'attr' => [
                    'class' => 'ui-select',
                    'data-placeholder' => 'Choisir un type de forfait',
                    'data-allow-empty' => 'true',
                ],
            ])
            ->add('price', TextType::class, [
                'label' => 'Prix',
                'required' => false,
                'attr' => [
                    'class' => 'form-input',
                    'placeholder' => 'Entrez le prix du forfait',
                ],
            ])
            ->add('status', ChoiceType::class, [
                'label' => 'Statut',
                'required' => false,
                'choices' => [
                    'Actif' => true,
                    'Inactif' => false
                ],
                'attr' => [
                    'class' => 'form-select'
                ]
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description',
                'required' => false,
                'attr' => [
                    'class' => 'form-input',
                    'rows' => 4,
                    'placeholder' => "Entrez la description de l'offre",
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
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => SimBundle::class,
        ]);
    }
}
