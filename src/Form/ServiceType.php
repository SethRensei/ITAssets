<?php

namespace App\Form;

use App\Entity\Service;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ServiceType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('id', NumberType::class, [
                'required' => false,
                'label' => 'ID du service',
                'attr' => [
                    'class' => 'form-input',
                    'placeholder' => "Entrez l'ID du service",
                ],
            ])
            ->add('name', TextType::class, [
                'required' => false,
                'label' => 'Nom du service',
                'attr' => [
                    'class' => 'form-input',
                    'placeholder' => 'Entrez le nom du service',
                ],
            ])
            ->add('acronym', TextType::class, [
                'required' => false,
                'label' => 'Sigle du service',
                'attr' => [
                    'class' => 'form-input',
                    'placeholder' => 'Entrez le sigle du service',
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Service::class,
        ]);
    }
}
