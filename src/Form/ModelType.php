<?php

namespace App\Form;

use App\Entity\AssetType;
use App\Entity\Brand;
use App\Entity\Model;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ModelType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Nom du modèle',
                'required' => false,
                'attr' => [
                    'class' => 'form-input',
                    'placeholder' => 'Entrez le nom du modèle',
                ],
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description',
                'required' => false,
                'attr' => [
                    'class' => 'form-input',
                    'rows' => 4,
                    'placeholder' => 'Entrez la description du modèle',
                ],
            ])
            ->add('brand', EntityType::class, [
                'class' => Brand::class,
                'choice_label' => 'name',
                'label' => 'Marque',
                'attr' => [
                    'class' => 'ui-select',
                    'data-placeholder' => "Choisir une marque",
                    'data-allow-empty' => 'true',
                    'data-search' => 'true',
                ],
            ])
            ->add('assetType', EntityType::class, [
                'class' => AssetType::class,
                'choice_label' => 'name',
                'label' => "Type d'actif",
                'attr' => [
                    'class' => 'ui-select',
                    'data-placeholder' => "Choisir un type d'asset",
                    'data-allow-empty' => 'true',
                    'data-search' => 'true',
                ],

            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Model::class,
        ]);
    }
}
