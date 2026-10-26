<?php

namespace App\Form;

use App\EniCore\EniCoreDirectory;
use App\Entity\Asset;
use App\Entity\Assignment;
use App\Enum\DeliveryMode;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\Extension\Core\Type\{ChoiceType, DateType, TextareaType, TextType};
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;

class AssignmentAssetType extends AbstractType
{
    public function __construct(private readonly EniCoreDirectory $directory)
    {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $assignment = $builder->getData() instanceof Assignment ? $builder->getData() : null;
        $currentAsset = $assignment?->getAsset();
        $currentDepartment = $assignment?->getDepartment();   // adapt to your entity getter
        $isEdit = $options['is_edit'];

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
            ->add('department', ChoiceType::class, [
                'label' => 'Département',
                'disabled' => $isEdit,
                'choices' => $this->directory->orgChoices(keep: [$currentDepartment]),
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
                // 'disabled' => $options['is_edit'],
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
                // 'disabled' => $options['is_edit'],
                'widget' => 'single_text',
                'attr' => [
                    'data-datepicker' => true,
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
                $isEdit,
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
        ;
    }

    private function addAssignedTo(FormInterface $form, ?string $value, bool $disabled): void
    {
        $form->add('assigned_to', ChoiceType::class, [
            'label' => 'Utilisateur',
            'disabled' => $disabled,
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
                'data-select-dataset-properties' => 'department,email',
            ],
        ]);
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
