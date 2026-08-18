<?php

namespace App\Form;

use App\Entity\Supplier;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class SupplierType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('code', TextType::class, [
                'label' => 'Code fournisseur',
                'required' => false,
                'attr' => [
                    'class' => 'form-input',
                    'placeholder' => 'Entrez le code du fournisseur',
                ],
            ])
            ->add('name', TextType::class, [
                'label' => 'Nom du fournisseur',
                'required' => false,
                'attr' => [
                    'class' => 'form-input',
                    'placeholder' => 'Entrez le nom du fournisseur',
                ],
            ])
            ->add('email', EmailType::class, [
                'label' => 'Email du fournisseur',
                'required' => false,
                'attr' => [
                    'class' => 'form-input',
                    'placeholder' => 'Entrez l\'email du fournisseur',
                ],
            ])
            ->add('phone', TextType::class, [
                'label' => 'Téléphone du fournisseur',
                'required' => false,
                'attr' => [
                    'class' => 'form-input',
                    'placeholder' => 'Entrez le téléphone du fournisseur',
                ],
            ])
            ->add('address', TextType::class, [
                'label' => 'Adresse du fournisseur',
                'required' => false,
                'attr' => [
                    'class' => 'form-input',
                    'placeholder' => 'Entrez l\'adresse du fournisseur',
                ],
            ])
            ->add('contact_name', TextType::class, [
                'label' => 'Nom du contact',
                'required' => false,
                'attr' => [
                    'class' => 'form-input',
                    'placeholder' => 'Entrez le nom du contact',
                ],
            ])
            ->add('alt_email', EmailType::class, [
                'label' => 'Email alternatif',
                'required' => false,
                'attr' => [
                    'class' => 'form-input',
                    'placeholder' => 'Entrez l\'email alternatif',
                ],
            ])
            ->add('alt_contact', TextType::class, [
                'label' => 'Contact alternatif',
                'required' => false,
                'attr' => [
                    'class' => 'form-input',
                    'placeholder' => 'Entrez le contact alternatif',
                ],
            ])
            ->add('status', ChoiceType::class, [
                'label' => 'Statut',
                'required' => true,
                'choices' => [
                    'Actif' => true,
                    'Inactif' => false
                ],
                'attr' => [
                    'class' => 'form-select'
                ]
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Supplier::class,
        ]);
    }
}
