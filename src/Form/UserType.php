<?php

namespace App\Form;

use App\Entity\ConnectedApps;
use App\Entity\Role;
use App\Entity\Service;
use App\Entity\User;
use App\Repository\ConnectedAppsRepository;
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
        $isEdit = $options['is_edit'];
        $builder
            ->add('username', TextType::class, [
                'required' => false,
                'label' => 'Username',
                'disabled' => $isEdit,
                'attr' => [
                    'class' => 'form-input',
                    'placeholder' => 'Entrez le ENINET\\UID ou un username',
                ],
            ])
            ->add('fullname', TextType::class, [
                'required' => false,
                'label' => 'Nom complet',
                'disabled' => $isEdit,
                'attr' => [
                    'class' => 'form-input',
                    'placeholder' => 'Entrez le nom complet',
                ],
            ])
            ->add('email', TextType::class, [
                'required' => false,
                'label' => 'Adresse email',
                'attr' => [
                    'class' => 'form-input',
                    'placeholder' => 'Entrez l\'adresse email',
                ],
            ])
            ->add('assignedRoles', EntityType::class, [
                'class' => Role::class,
                'choice_label' => 'label',
                'label' => 'Profils',
                'multiple' => true,
                'by_reference' => false,
                'attr' => [
                    'class' => 'ui-select',
                    'data-placeholder' => 'Choisir un ou plusieurs profils',
                    'data-allow-empty' => 'true',
                    'data-search' => 'true',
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
            ->add('service', EntityType::class, [
                'class' => Service::class,
                'choice_label' => 'name',
                'label' => 'Service',
                'attr' => [
                    'class' => 'ui-select',
                    'data-placeholder' => 'Choisir un service',
                    'data-allow-empty' => 'true',
                    'data-search' => 'true',
                ]
            ])
        ;

        if (!$isEdit) {
            $builder->add('applications', EntityType::class, [
                'class' => ConnectedApps::class,
                'choice_label' => 'name',
                'label' => 'Applications',
                'multiple' => true,
                'mapped' => false,
                'required' => false,
                'query_builder' => static fn (ConnectedAppsRepository $repository) => $repository
                    ->createQueryBuilder('application')
                    ->andWhere('application.is_active = :active')
                    ->setParameter('active', true)
                    ->orderBy('application.name', 'ASC'),
                'attr' => [
                    'class' => 'ui-select',
                    'data-placeholder' => 'Ajouter des applications',
                    'data-allow-empty' => 'true',
                    'data-search' => 'true',
                ],
            ]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => User::class,
            'is_edit' => false, // valeur par défaut : création
        ]);
        $resolver->setAllowedTypes('is_edit', 'bool');
    }
}
