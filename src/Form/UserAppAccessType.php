<?php

namespace App\Form;

use App\Entity\User;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class UserAppAccessType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('accounts', EntityType::class, [
            'class' => User::class,
            'choice_label' => static fn (User $user): string =>
                trim(($user->getFullname() ?? '').' ('.$user->getUsername().')'),
            'choices' => $options['users'],
            'multiple' => true,
            'expanded' => false,
            'mapped' => false,
            'label' => 'Utilisateurs',
            'required' => true,
            'attr' => [
                'class' => 'ui-select',
                'data-placeholder' => 'Choisir un ou plusieurs utilisateurs',
                'data-allow-empty' => 'true',
                'data-search' => 'true',
            ],
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'users' => [],
        ]);
        $resolver->setAllowedTypes('users', 'array');
    }
}
