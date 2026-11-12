<?php

namespace App\Form;

use App\Entity\Service;
use App\Entity\User;
use App\Enum\UserRole;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

use Symfony\Component\Validator\Constraints as Assert;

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
            ->add('roles', ChoiceType::class, [
                'label' => 'Profils',
                'choices' => array_combine(
                    array_map(static fn (UserRole $role): string => $role->label(), UserRole::cases()),
                    array_map(static fn (UserRole $role): string => $role->value, UserRole::cases()),
                ),
                'multiple' => true,
                'attr' => [
                    'class' => 'ui-select',
                    'data-placeholder' => 'Choisir un ou plusieurs profils',
                    'data-allow-empty' => 'true',
                    'data-search' => 'true',
                    'data-array-format ' => "php",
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
            $builder->add('plainPassword', PasswordType::class, [
                'label' => 'Mot de passe',
                'mapped' => false,
                'required' => false,
                'attr' => [
                    'autocomplete' => 'new-password',
                    'class' => 'form-input',
                    'placeholder' => 'Saisissez le mot de passe',
                ],
                'constraints' => [
                    new Assert\NotBlank([
                        'message' => 'Veuillez entrer un mot de passe.',
                    ]),
                    new Assert\Length(
                        min: 6,
                        minMessage: 'Votre mot de passe doit contenir au moins {{ limit }} caractères.',
                        // max length allowed by Symfony for security reasons
                        max: 4096,
                    ),
                    new Assert\Regex(
                        pattern: '/^(?=.*[A-Za-z])(?=.*\d)(?=.*[@$!%*#?&]).{6,30}$/',
                        message: 'Le mot de passe doit contenir au moins une lettre, un chiffre et un caractère spécial (@$!%*#?&).',
                    ),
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
