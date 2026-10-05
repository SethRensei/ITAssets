<?php

namespace App\Form;

use App\DTO\MyAccountData;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotBlank;

final class MyAccountType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('fullname', TextType::class, [
                'label' => 'Nom complet',
                'attr' => [
                    'class' => 'form-input',
                    'autocomplete' => 'name',
                ],
            ])
            ->add('currentPassword', PasswordType::class, [
                'required' => false,
                'label' => 'Mot de passe actuel',
                'help' => 'Obligatoire uniquement si vous modifiez votre mot de passe.',
                'attr' => [
                    'class' => 'input-pass border-primary-300 focus:ring-2 focus:ring-primary-500 focus:border-primary-500',
                    'autocomplete' => 'current-password',
                ],
            ])
            ->add('plainPassword', PasswordType::class, [
                'required' => $options['password_change_required'],
                'label' => 'Nouveau mot de passe',
                'help' => $options['password_change_required']
                    ? 'Vous devez choisir un nouveau mot de passe avant de continuer.'
                    : 'Laissez ce champ vide pour conserver votre mot de passe actuel.',
                'constraints' => $options['password_change_required']
                    ? [new NotBlank(message: 'Veuillez saisir votre nouveau mot de passe.')]
                    : [],
                'attr' => [
                    'class' => 'input-pass border-primary-300 focus:ring-2 focus:ring-primary-500 focus:border-primary-500',
                    'autocomplete' => 'new-password',
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => MyAccountData::class,
            'password_change_required' => false,
        ]);
        $resolver->setAllowedTypes('password_change_required', 'bool');
    }
}
