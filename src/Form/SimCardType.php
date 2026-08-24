<?php

namespace App\Form;

use App\Entity\Package;
// use App\Entity\Service;
use App\Entity\SimCard;
// use App\Entity\Status;
use App\Enum\SimStatutEnum;
use App\Repository\PackageRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\Extension\Core\Type\{DateType, EnumType, TextareaType, TextType};
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class SimCardType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('phone', TextType::class, [
                'label' => "N] téléphone",
                'required' => false,
                'attr' => [
                    'class' => 'form-input',
                    'placeholder' => "Saisir le numéro de téléphone",
                ],
            ])
            ->add('iccid', TextType::class, [
                'label' => "Iccid",
                'required' => false,
                'attr' => [
                    'class' => 'form-input',
                    'placeholder' => "Saisir ICCID",
                ],
            ])
            ->add('sim_status', EnumType::class, [
                'class' => SimStatutEnum::class,
                'required' => false,
                'choice_label' => fn(SimStatutEnum $status) => $status->getLabel(),
                'attr' => [
                    'class' => 'form-select'
                ]
            ])
            ->add('pin_code', TextType::class, [
                'label' => "Code PIN 1",
                'required' => false,
                'attr' => [
                    'class' => 'form-input',
                    'placeholder' => "Saisir le Code PIN 1",
                ],
            ])
            ->add('pin_code_2', TextType::class, [
                'label' => "Code PIN 2",
                'required' => false,
                'attr' => [
                    'class' => 'form-input',
                    'placeholder' => "Saisir le Code PIN 2",
                ],
            ])
            ->add('puk_code', TextType::class, [
                'label' => "Code PUK 1",
                'required' => false,
                'attr' => [
                    'class' => 'form-input',
                    'placeholder' => "Saisir le Code PUK 1",
                ],
            ])
            ->add('puk_code_2', TextType::class, [
                'label' => "Code PUK 2",
                'required' => false,
                'attr' => [
                    'class' => 'form-input',
                    'placeholder' => "Saisir le Code PUK 2",
                ],
            ])
            ->add('activate_at', DateType::class, [
                'label' => "Date d'activation",
                'required' => false,
                'widget' => 'single_text',
                'attr' => [
                    'data-datepicker' => true
                ]
            ])
            ->add('notes', TextareaType::class, [
                'label' => 'Commentaires',
                'required' => false,
                'attr' => [
                    'class' => 'form-input',
                    'rows' => 4,
                    'placeholder' => 'Saisir un commentaire',
                ],
            ])
            ->add('package', EntityType::class, [
                'class' => Package::class,
                'choice_label' => function (Package $p) {
                    return sprintf('%s — %s (%s)', $p->getOperator()->getName(), $p->getName(), $p->getPaymentMode()->label());
                },
                'query_builder' => fn(PackageRepository $r) => $r->createQueryBuilder('p')
                    ->join('p.operator', 's')
                    ->andWhere('p.is_active = true')
                    ->andWhere('s.status = true')
                    ->orderBy('s.name', 'ASC')->addOrderBy('p.name', 'ASC'),
                'group_by' => fn(Package $p) => $p->getOperator()->getName(),
                'attr' => [
                    'class' => 'ui-select',
                    'data-placeholder' => 'Choisir un package',
                    'data-allow-empty' => 'true',
                    'data-search' => 'true',
                ],
            ])
            /* ->add('status', EntityType::class, [
                'class' => Status::class,
                'choice_label' => 'label',
                'attr' => [
                    'class' => 'ui-select',
                    'data-placeholder' => 'Choisir un statut',
                    'data-allow-empty' => 'true',
                    'data-search' => 'true',
                ],
            ])
            ->add('service', EntityType::class, [
                'class' => Service::class,
                'choice_label' => 'name',
                'attr' => [
                    'class' => 'ui-select',
                    'data-placeholder' => 'Choisir un service',
                    'data-allow-empty' => 'true',
                    'data-search' => 'true',
                ],
            ]) */
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => SimCard::class,
        ]);
    }
}
