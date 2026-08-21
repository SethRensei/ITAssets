<?php

namespace App\Form;

use App\Entity\OfferType;
use App\Enum\PackageType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class OfferTypeType extends AbstractType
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
                'choice_label' => fn (PackageType $choice): string => $choice->label(),
                'choice_value' => fn (?PackageType $choice): ?string => $choice?->value,
                'attr' => [
                    'class' => 'ui-select',
                    'data-placeholder' => 'Choisir un type de forfait',
                    'data-allow-empty' => 'true',
                ],
            ])
            ->add('data_quota', TextType::class, [
                'label' => 'Ref. Quota data',
                'required' => false,
                'attr' => [
                    'class' => 'form-input',
                    'placeholder' => 'Entrez le quota forfait data',
                ],
            ])
            ->add('voice_quota', TextType::class, [
                'label' => 'Ref. Quota voix',
                'required' => false,
                'attr' => [
                    'class' => 'form-input',
                    'placeholder' => 'Entrez le quota forfait minutes',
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
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => OfferType::class,
        ]);
    }
}
