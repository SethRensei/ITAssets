<?php

namespace App\Form;

use App\Entity\Asset;
use App\Entity\Assignment;
use App\Enum\DeliveryMode;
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
        /** @var Assignment|null $simAssignment */
        $simAssignment = $options['data'] ?? null;

        $departments = [];
        $users = [];
        $userDepartments = [];
        $userEmails = [];
        $currentAsset = $builder->getData() instanceof Assignment ? $builder->getData()->getAsset() : null;
        $currentAssignedTo = $builder->getData() instanceof Assignment ? $builder->getData()->getAssignedTo() : null;

        foreach ($this->extRepo->getDepartments() ?? [] as $dep)
            $departments[$dep->name] = $dep->dep_code;

        foreach ($this->extRepo->getUsers() ?? [] as $u) {
            if ($u->status == false)
                continue;
            $users[$u->fullname] = $u->fullname;
            $userDepartments[$u->fullname] = $u->dep_code;
            $userEmails[$u->fullname] = $u->email;
        }

        if ($currentAssignedTo !== null && !isset($users[$currentAssignedTo]))
            $users[$currentAssignedTo] = $currentAssignedTo;

        ksort($departments);
        ksort($users);

        $builder
            ->add('asset', EntityType::class, [
                'class' => Asset::class,
                'disabled' => $options['is_edit'],
                'query_builder' => function ($repository) use ($currentAsset) {
                    $queryBuilder = $repository->createQueryBuilder('asset')
                        ->leftJoin('asset.status', 'status')
                        ->orderBy('asset.tag', 'ASC');

                    if ($currentAsset === null) {
                        return $queryBuilder
                            ->andWhere('status.code = :statusCode')
                            ->setParameter('statusCode', 'NATR');
                    }

                    return $queryBuilder
                        ->andWhere(
                            $queryBuilder->expr()->orX(
                                'status.code = :statusCode',
                                'asset = :currentAsset'
                            )
                        )
                        ->setParameter('statusCode', 'NATR')
                        ->setParameter('currentAsset', $currentAsset);
                },
                'choice_label' => fn(Asset $asset) => $asset->getTag() ?? $asset->getName() . ' — ' . $asset->getSerialNumber() ?? $asset->getModel()->getName(),
                'attr' => [
                    'class' => 'ui-select',
                    'data-placeholder' => '— Choisir un asset —',
                    'data-allow-empty' => 'true',
                    'data-search' => 'true',
                ],
            ])
            ->add('assigned_to', ChoiceType::class, [
                'label' => "Utilisateur",
                'disabled' => $options['is_edit'],
                'choices' => $users,
                'choice_attr' => function (?string $choice) use ($userDepartments, $userEmails) {
                    if ($choice === null) {
                        return [];
                    }

                    $attrs = [];

                    if (isset($userDepartments[$choice])) {
                        $attrs['data-department'] = $userDepartments[$choice];
                    }

                    if (isset($userEmails[$choice])) {
                        $attrs['data-email'] = $userEmails[$choice];
                    }

                    return $attrs;
                },
                'attr' => [
                    'class' => 'ui-select',
                    'data-placeholder' => '— Choisir un utilisateur —',
                    'data-allow-empty' => 'true',
                    'data-search' => 'true',
                    'data-creatable' => 'true',
                    // Attributs Stimulus intégrés
                    'data-controller' => 'select-dataset',
                    'data-action' => 'select:change->select-dataset#change',
                    'data-select-dataset-properties' => 'department,email',
                ],
            ])
            ->add('department', ChoiceType::class, [
                'label' => "Département",
                'disabled' => $options['is_edit'],
                'choices' => $departments,
                'attr' => [
                    'class' => 'ui-select',
                    'data-placeholder' => '— Choisir un département —',
                    'data-allow-empty' => 'true',
                    'data-search' => 'true',
                ],
            ])
            ->add('recipient_email', TextType::class, [
                'label' => 'E-mail',
                'required' => false,
                'disabled' => $options['is_edit'],
                'attr' => [
                    'class' => 'form-input',
                    'placeholder' => "Adresse e-mail du destinataire",
                ],
            ])
            ->add('delivery_mode', ChoiceType::class, [
                'label' => "Mode livraison",
                'disabled' => $options['is_edit'],
                'choices' => DeliveryMode::cases(),
                'choice_label' => fn(DeliveryMode $mode): string => $mode->label(),
                'choice_value' => fn(?DeliveryMode $mode): ?string => $mode?->value,
                'attr' => [
                    'class' => 'ui-select',
                    'data-placeholder' => '— Mode de livraison —',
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
                'disabled' => $options['is_edit'],
                'attr' => [
                    'class' => 'form-input',
                    'placeholder' => "Saisir l'ID du workflow associé",
                ],
            ])
            ->add('accessories', TextType::class, [
                'label' => 'Accéssoires',
                'required' => false,
                'disabled' => $options['is_edit'],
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
            ->add('planned_return_at', DateType::class, [
                'label' => "Date prévue de récupération",
                'required' => false,
                'disabled' => $options['is_edit'],
                'widget' => 'single_text',
                'attr' => [
                    'data-datepicker' => true,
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
