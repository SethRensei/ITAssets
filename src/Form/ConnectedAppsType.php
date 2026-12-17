<?php

namespace App\Form;

use App\Entity\ConnectedApps;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\UrlType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class ConnectedAppsType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Nom',
                'required' => false,
                'attr' => ['class' => 'form-input', 'maxlength' => 120],
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description',
                'required' => false,
                'attr' => ['class' => 'form-input', 'rows' => 4],
            ])
            ->add('url', UrlType::class, [
                'label' => 'URL',
                'required' => false,
                'default_protocol' => 'https',
                'attr' => ['class' => 'form-input', 'maxlength' => 500],
            ])
            ->add('isActive', ChoiceType::class, [
                'label' => 'Statut',
                'required' => true,
                'choices' => [
                    'Actif' => true,
                    'Inactif' => false
                ],
                'attr' => [
                    'class' => 'form-select'
                ]
            ]);            
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => ConnectedApps::class,
        ]);
    }
}
