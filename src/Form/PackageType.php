<?php

namespace App\Form;

use App\Entity\OfferType;
use App\Entity\Package;
use App\Entity\Supplier;
use App\Enum\PaymentMode;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class PackageType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Nom commercial',
                'required' => false,
                'attr' => [
                    'class' => 'form-input',
                    'placeholder' => "Ex: MTN Data Pro 20Go",
                ],
            ])
            ->add('code_offer', TextType::class, [
                'label' => 'Code offre',
                'required' => false,
                'attr' => [
                    'class' => 'form-input',
                    'placeholder' => "Entrez le code d'offre opérateur",
                ],
            ])
            ->add('payment_mode', ChoiceType::class, [
                'label' => 'Mode paiement',
                'required' => false,
                'choices' => PaymentMode::cases(),
                'choice_label' => fn(PaymentMode $choice): string => $choice->label(),
                'choice_value' => fn(?PaymentMode $choice): ?string => $choice?->value,
                'placeholder' => 'Choisir un mode de paiement',
                'attr' => [
                    'class' => 'form-select',
                ],
            ])
            ->add('bs_price', TextType::class, [
                'label' => 'Prix de base',
                'required' => false,
                'attr' => [
                    'class' => 'form-input',
                    'placeholder' => "Coût fixe mensuel HT en FCFA",
                ],
            ])
            ->add('data_quota', TextType::class, [
                'label' => 'Quota Data Mb',
                'required' => false,
                'attr' => [
                    'class' => 'form-input',
                    'placeholder' => "Entrez le quota forfait data",
                ],
            ])
            ->add('voice_quota', TextType::class, [
                'label' => 'Quota voix',
                'required' => false,
                'attr' => [
                    'class' => 'form-input',
                    'placeholder' => "Entrez le quota forfait minutes",
                ],
            ])
            ->add('extra_voice_cost', TextType::class, [
                'label' => 'Coût minute hors forfait',
                'required' => false,
                'attr' => [
                    'class' => 'form-input',
                    'placeholder' => "Entrez le coût hors forfait",
                ],
            ])
            ->add('extra_data_cost', TextType::class, [
                'label' => 'Coût data hors forfait',
                'required' => false,
                'attr' => [
                    'class' => 'form-input',
                    'placeholder' => "Entrez le coût hors forfait",
                ],
            ])
            ->add('offerType', EntityType::class, [
                'class' => OfferType::class,
                'label' => 'Type d\'offre',
                'choice_label' => 'name',
                'attr' => [
                    'class' => 'ui-select',
                    'data-allow-empty' => 'true',
                    'data-placeholder' => 'Choisir un type d\'offre',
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
            'data_class' => Package::class,
        ]);
    }
}
