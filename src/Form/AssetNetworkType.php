<?php

namespace App\Form;

use App\Entity\AssetNetwork;
use App\Entity\AssetType;
use App\Entity\Brand;
use App\Entity\Model;
use App\Entity\User;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class AssetNetworkType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('hostname')
            ->add('ipAddress')
            ->add('serialNumber')
            ->add('IOSVersion')
            ->add('status')
            ->add('site')
            ->add('subSite')
            ->add('statusSmartNet')
            ->add('macAddress')
            ->add('endOfLife')
            ->add('endOfSupport')
            ->add('underWarranty')
            ->add('warrantyExpired')
            ->add('warrantyType')
            ->add('description')
            ->add('createdAt', null, [
                'widget' => 'single_text',
            ])
            ->add('acquiredAt', null, [
                'widget' => 'single_text',
            ])
            ->add('model', EntityType::class, [
                'class' => Model::class,
                'choice_label' => 'id',
            ])
            ->add('equipmentType', EntityType::class, [
                'class' => AssetType::class,
                'choice_label' => 'id',
            ])
            ->add('brand', EntityType::class, [
                'class' => Brand::class,
                'choice_label' => 'id',
            ])
            ->add('createdBy', EntityType::class, [
                'class' => User::class,
                'choice_label' => 'id',
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => AssetNetwork::class,
        ]);
    }
}
