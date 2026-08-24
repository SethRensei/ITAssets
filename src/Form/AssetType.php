<?php

namespace App\Form;

use App\Entity\Asset;
use App\Entity\Model;
use App\Entity\Service;
use App\Entity\Status;
use App\Entity\Supplier;
use App\Repository\ExternalRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\Extension\Core\Type\{ChoiceType, DateType, TextType};
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class AssetType extends AbstractType
{
    public function __construct(private readonly ExternalRepository $extRepo)
    { }
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $loactions = [];

        foreach($this->extRepo->getLocations() ?? [] as $location) {
            if ($location->is_active == false)
                continue;

            $loactions[$location->name_location] = $location->name_location;
        }

        ksort($loactions);

        $builder
            ->add('name', TextType::class, [
                'label' => "Nom",
                'required' => false,
                'attr' => [
                    'class' => 'form-input',
                    'placeholder' => "Saisir le nom de l'asset",
                ],
            ])
            ->add('serial_number', TextType::class, [
                'label' => 'N° serie',
                'required' => false,
                'attr' => [
                    'class' => 'form-input',
                    'placeholder' => "Saisir le numéro de serie",
                ],
            ])
            ->add('state', ChoiceType::class, [
                'required' => false,
                'choices' => [
                    'neuf' => 'neuf',
                    'usagé' => 'usagé',
                    'endommag' => 'endommagé',
                    'défectueux' => 'défectueux',
                    'HS' => 'HS',
                ],
                'label' => 'Etat',
                'placeholder' => 'Choisir un état',
                'attr' => [
                    'class' => 'form-select'
                ],
                'label_attr' => ['class' => 'form-label']
            ])
            ->add('acquired_at', DateType::class, [
                'label' => "Date d'acquisition",
                'required' => false,
                'widget' => 'single_text',
                'attr' => [
                    'data-datepicker' => true
                ]
            ])
            ->add('tag', TextType::class, [
                'label' => 'Tag',
                'required' => false,
                'attr' => [
                    'class' => 'form-input',
                    'placeholder' => "Saisir un tag pour l'asset",
                ],
            ])
            ->add('location', ChoiceType::class, [
                'label' => "Site",
                'choices' => $loactions,
                'attr' => [
                    'class' => 'ui-select',
                    'data-placeholder' => 'Choisir un site',
                    'data-allow-empty' => 'true',
                    'data-search' => 'true',
                ],

            ])
            ->add('status', EntityType::class, [
                'class' => Status::class,
                'label' => 'Status',
                'choice_label' => 'label',
                'attr' => [
                    'class' => 'ui-select',
                    'data-placeholder' => 'Choisir un statut',
                    'data-allow-empty' => 'true',
                ],
            ])
            ->add('model', EntityType::class, [
                'class' => Model::class,
                'label' => 'Modèle',
                'choice_label' => 'name',
                'attr' => [
                    'class' => 'ui-select',
                    'data-placeholder' => 'Choisir un modèle',
                    'data-allow-empty' => 'true',
                    'data-search' => 'true',
                ],
            ])
            ->add('supplier', EntityType::class, [
                'class' => Supplier::class,
                'label' => 'Fournisseur',
                'choice_label' => 'name',
                'attr' => [
                    'class' => 'ui-select',
                    'data-placeholder' => 'Choisir un fournisseur',
                    'data-allow-empty' => 'true',
                    'data-search' => 'true',
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Asset::class,
        ]);
    }
}
