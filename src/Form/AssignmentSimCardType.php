<?php

namespace App\Form;

use App\EniCore\EniCoreDirectory;
use App\Entity\Assignment;
use App\Entity\SimCard;
use App\Repository\SimCardRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\Extension\Core\Type\{ChoiceType, DateType, TextareaType, TextType};
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;

class AssignmentSimCardType extends AbstractType
{
    public function __construct(private readonly EniCoreDirectory $directory)
    {
    }


    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var Assignment|null $simAssignment */
        $assignment = $builder->getData() instanceof Assignment ? $builder->getData() : null;

        $currentDepartment = $assignment?->getDepartment();   // adapt to your entity getter
        $currentSimCard = $assignment?->getSimCard();   // adapt to your entity getter
        $isEdit = $options['is_edit'];
         
        $builder
            ->add('simCard', EntityType::class, [
                'class' => SimCard::class,
                'disabled' => $isEdit,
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
            ->add('department', ChoiceType::class, [
                'label' => "Département",
                // 'disabled' => $isEdit,
                'choices' => $this->directory->orgChoices(keep: [$currentDepartment]),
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

        $builder->addEventListener(FormEvents::PRE_SET_DATA, function (FormEvent $event) use ($isEdit): void {
            $data = $event->getData();
            $this->addAssignedTo($event->getForm(), $data instanceof Assignment ? $data->getAssignedTo() : null, $isEdit);
        });

        // On submit: the browser sends a username the server never listed (typeahead / free text),
        // so the submitted value becomes the only accepted choice
        $builder->addEventListener(FormEvents::PRE_SUBMIT, function (FormEvent $event) use ($isEdit): void {
            $submitted = $event->getData()['assigned_to'] ?? null;
            $this->addAssignedTo(
                $event->getForm(),
                is_string($submitted) && trim($submitted) !== '' ? trim($submitted) : null,
                $isEdit
            );
        });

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

    private function addAssignedTo(FormInterface $form, ?string $value, bool $disabled = false): void
    {
        $form->add('assigned_to', ChoiceType::class, [
            'label' => 'Utilisateur',
            // 'disabled' => $disabled,
            'choices' => $value !== null ? [$value => $value] : [],
            'constraints' => [new Length(max: 75)],
            'attr' => [
                'class' => 'ui-select',
                'data-placeholder' => '— Choisir un utilisateur —',
                'data-allow-empty' => 'true',
                'data-search' => 'true',
                'data-creatable' => 'true',
                'data-enicore-select' => 'users',   // picked up by enicore-boot.js
                // Stimulus: unchanged, department/email now come from the API result
                'data-controller' => 'select-dataset',
                'data-action' => 'select:change->select-dataset#change',
                'data-select-dataset-properties' => 'department',
            ],
        ]);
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
