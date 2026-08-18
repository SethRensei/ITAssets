<?php

namespace App\Form;

use App\Entity\Service;
use App\Entity\User;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class UserType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('username', TextType::class, [
                'required' => false,
                'label' => 'UID',
                'attr' => [
                    'class' => 'form-input',
                    'placeholder' => 'Entrez le ENINET\\UID de l\'utilisateur',
                ],
            ])
            ->add('fullname', TextType::class, [
                'required' => false,
                'label' => 'Nom complet',
                'attr' => [
                    'class' => 'form-input',
                    'placeholder' => 'Entrez le nom complet',
                ],
            ])
            ->add('roles', ChoiceType::class, [
                'label' => 'Profils',
                'choices' => [
                    '👤 Employé' => 'ROLE_EMPLOYEE',
                    '🛠️ Opérateur' => 'ROLE_OPERATOR',
                    '👔 Responsable Service' => 'ROLE_SERVICE_MANAGER',
                    '📦 Asset Manager' => 'ROLE_ASSET_MANAGER',
                    '⚙️ Administrateur IT' => 'ROLE_IT_ADMIN',
                ],
                'multiple' => true,
                'attr' => [
                    'class' => 'form-select',
                ],
                'label_attr' => ['class' => 'form-label'],
            ])
            ->add('tag', TextType::class, [
                'required' => false,
                'label' => 'Tag',
                'attr' => [
                    'class' => 'form-input',
                    'placeholder' => 'Entrez le tag de l\'utilisateur',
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
            ->add('service_id', EntityType::class, [
                'class' => Service::class,
                'required' => false,
                'choice_label' => 'name',
                'label' => 'Service',
                'attr' => [
                    'class' => 'form-input'

                ]
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => User::class,
        ]);
    }
}
