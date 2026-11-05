<?php

namespace App\Form;

use App\Entity\Assignment;
use App\Entity\SimCard;
use App\Repository\ExternalRepository;
use App\Repository\SimCardRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\Extension\Core\Type\{ChoiceType, DateType, TextareaType, TextType};
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class AssignmentSimCardType extends AbstractType
{
    public function __construct(private readonly ExternalRepository $extRepo) {}

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var Assignment|null $simAssignment */
        $simAssignment = $options['data'] ?? null;

        $departments = [];
        $users = [];
        $userDepartments = [];
        $currentSimCard = $builder->getData() instanceof Assignment ? $builder->getData()->getSimCard() : null;
        $currentAssignedTo = $builder->getData() instanceof Assignment ? $builder->getData()->getAssignedTo() : null;

        foreach ($this->extRepo->getDepartments() ?? [] as $dep)
            $departments[$dep->name] = $dep->dep_code;

        foreach ($this->extRepo->getUsers() ?? [] as $u) {
            if ($u->status == false)
                continue;
            $users[$u->fullname] = $u->fullname;
            $userDepartments[$u->fullname] = $u->dep_code;
        }

        // L'utilisateur actuellement assigné peut avoir été désactivé/supprimé
        // entre temps : on le réinjecte pour qu'il reste sélectionnable/affiché,
        // sinon ChoiceType rejette la valeur stockée en base avec
        // "The selected choice is invalid."
        if ($currentAssignedTo !== null && !isset($users[$currentAssignedTo]))
            $users[$currentAssignedTo] = $currentAssignedTo;

        ksort($departments);
        ksort($users);
        
        $builder
            ->add('simCard', EntityType::class, [
                'class' => SimCard::class,
                'disabled' => $options['is_edit'],
                'query_builder' => function (SimCardRepository $repository) use ($currentSimCard) {
                    $queryBuilder = $repository->createQueryBuilder('simCard')
                        ->leftJoin(
                            'simCard.assignments',
                            'activeAssignment',
                            'WITH',
                            'activeAssignment.returned_at IS NULL'
                        )
                        ->andWhere('activeAssignment.id IS NULL')
                        ->orderBy('simCard.phone', 'ASC')
                        ->distinct();

                    if ($currentSimCard !== null) {
                        $queryBuilder
                            ->orWhere('simCard = :currentSimCard')
                            ->setParameter('currentSimCard', $currentSimCard);
                    }

                    return $queryBuilder;
                },
                'choice_label' => function (SimCard $sim) {
                    return sprintf(
                        '%s — %s',
                        $sim->getPhone(),
                        $sim->getOperator()?->getName() ?? 'Sans opérateur'
                    );
                },
                'attr' => [
                    'class' => 'ui-select',
                    'data-placeholder' => '— Choisir une carte SIM —',
                    'data-allow-empty' => 'true',
                    'data-search' => 'true',
                ],
            ])
            ->add('assigned_to', ChoiceType::class, [
                'label' => "Utilisateur",
                // 'disabled' => $options['is_edit'],
                'choices' => $users,
                'choice_attr' => function (?string $choice) use ($userDepartments) {
                    if ($choice === null) {
                        return [];
                    }
                    $attrs = [];
                    if (isset($userDepartments[$choice])) {
                        $attrs['data-department'] = $userDepartments[$choice];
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
                    'data-select-dataset-property' => 'department',
                ],
            ])
            ->add('department', ChoiceType::class, [
                'label' => "Département",
                // 'disabled' => $options['is_edit'],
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
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Assignment::class,
            'validation_groups' => ['Default', 'sim_assignment'],
            'is_edit' => false, // valeur par défaut : création
        ]);
        $resolver->setAllowedTypes('is_edit', 'bool');
    }
}
