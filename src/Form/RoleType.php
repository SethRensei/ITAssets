<?php

namespace App\Form;

use App\Entity\Role;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class RoleType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('id', IntegerType::class, [
                'label' => 'Identifiant',
                'disabled' => $options['is_edit'],
                'invalid_message' => "L'identifiant doit être un nombre entier.",
                'attr' => [
                    'class' => 'form-input',
                    'min' => 1,
                    'step' => 1,
                ],
            ])
            ->add('name', TextType::class, [
                'label' => 'Nom technique',
                'attr' => [
                    'class' => 'form-input',
                    'placeholder' => 'ROLE_EXAMPLE',
                ],
            ])
            ->add('label', TextType::class, [
                'label' => 'Étiquette',
                'attr' => [
                    'class' => 'form-input',
                    'placeholder' => 'Libellé affiché',
                ],
            ])
            ->add('bgColor', TextType::class, [
                'label' => 'Couleur de fond',
                'required' => false,
                'attr' => [
                    'class' => 'form-input',
                    'placeholder' => '#RRGGBB',
                    'pattern' => '#[0-9A-Fa-f]{6}',
                ],
            ])
            ->add('txColor', TextType::class, [
                'label' => 'Couleur du texte',
                'required' => false,
                'attr' => [
                    'class' => 'form-input',
                    'placeholder' => '#RRGGBB',
                    'pattern' => '#[0-9A-Fa-f]{6}',
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Role::class,
            'is_edit' => false,
        ]);
        $resolver->setAllowedTypes('is_edit', 'bool');
    }
}
