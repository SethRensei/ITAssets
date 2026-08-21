<?php

namespace App\Form;

use App\Entity\Package;
use App\Entity\Service;
use App\Entity\SimCard;
use App\Entity\Status;
use App\Entity\User;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class SimCardType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('phone')
            ->add('iccid')
            ->add('sim_status')
            ->add('pin_code')
            ->add('pin_code_2')
            ->add('puk_code')
            ->add('puk_code_2')
            ->add('notes')
            ->add('created_at', null, [
                'widget' => 'single_text',
            ])
            ->add('package', EntityType::class, [
                'class' => Package::class,
                'choice_label' => 'id',
            ])
            ->add('status', EntityType::class, [
                'class' => Status::class,
                'choice_label' => 'id',
            ])
            ->add('service', EntityType::class, [
                'class' => Service::class,
                'choice_label' => 'id',
            ])
            ->add('created_by', EntityType::class, [
                'class' => User::class,
                'choice_label' => 'id',
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => SimCard::class,
        ]);
    }
}
