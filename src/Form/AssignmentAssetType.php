<?php

namespace App\Form;

use App\Entity\Asset;
use App\Entity\Assignment;
use App\Repository\ExternalRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\Extension\Core\Type\{ChoiceType, DateType, TextareaType, TextType};
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class AssignmentAssetType extends AbstractType
{
    public function __construct(private readonly ExternalRepository $extRepo) {}

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $departments = [];
        $users = [];
        $userDepartments = [];

        foreach ($this->extRepo->getDepartments() ?? [] as $dep)
            $departments[$dep->name] = $dep->dep_code;

        foreach ($this->extRepo->getUsers() ?? [] as $u) {
            if ($u->status == false)
                continue;
            $users[$u->fullname] = $u->fullname;
            $userDepartments[$u->fullname] = $u->dep_code;
        }

        ksort($departments);
        ksort($users);

        $builder
            ->add('asset', EntityType::class, [
                'class' => Asset::class,
                'choice_label' => 'id',
                'attr' => [
                    'class' => 'ui-select',
                    'data-placeholder' => '— Choisir un asset —',
                    'data-allow-empty' => 'true',
                    'data-search' => 'true',
                ],
            ])
            ->add('assigned_to', ChoiceType::class, [
                'label' => "Utilisateur",
                'choices' => $users,
                'choice_attr' => function (?string $choice) use ($userDepartments) {
                    return $choice !== null && isset($userDepartments[$choice])
                        ? ['data-department' => $userDepartments[$choice]]
                        : [];
                },
                'attr' => [
                    'class' => 'ui-select',
                    'data-placeholder' => '— Choisir un utilisateur —',
                    'data-allow-empty' => 'true',
                    'data-search' => 'true',
                    // Attributs Stimulus intégrés
                    'data-controller' => 'select-dataset',
                    'data-action' => 'select:change->select-dataset#change',
                    'data-select-dataset-property' => 'department',
                ],
            ])
            ->add('department', ChoiceType::class, [
                'label' => "Département",
                'choices' => $departments,
                'attr' => [
                    'class' => 'ui-select',
                    'data-placeholder' => '— Choisir un département —',
                    'data-allow-empty' => 'true',
                    'data-search' => 'true',
                ],
            ])
            ->add('assigned_at', DateType::class, [
                'label' => "Date d'affectation",
                'required' => false,
                'widget' => 'single_text',
                'attr' => [
                    'data-datepicker' => true
                ]
            ])
            ->add('workflow_id', TextType::class, [
                'label' => 'Workflow',
                'required' => false,
                'attr' => [
                    'class' => 'form-input',
                    'placeholder' => "Saisir l'ID du workflow associé",
                ],
            ])
            ->add('accessories', TextType::class, [
                'label' => 'Accéssoires',
                'required' => false,
                'attr' => [
                    'class' => 'form-input',
                    'placeholder' => "Entrez les accessoires",
                ],
            ])
            ->add('comment', TextareaType::class, [
                'label' => 'Commentaires',
                'required' => false,
                'attr' => [
                    'class' => 'form-input',
                    'rows' => 4,
                    'placeholder' => 'Entrez une description',
                ],
            ])
        ;

        if ($options['is_edit']) {
            $builder
                ->add('returned_at', DateType::class, [
                    'label' => "Date de retour",
                    'required' => false,
                    'widget' => 'single_text',
                    'attr' => [
                        'data-datepicker' => true,
                    ],
                ])
                ->add('return_condition', TextType::class, [
                    'label' => 'Condition de retour',
                    'required' => false,
                    'attr' => [
                        'class' => 'form-input',
                        'placeholder' => "Entrez la condition de retour",
                    ],
                ])
            ;
        }
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Assignment::class,
            'validation_groups' => ['Default', 'asset_assignment'],
            'is_edit' => false, // valeur par défaut : création
        ]);
        $resolver->setAllowedTypes('is_edit', 'bool');
    }
}
