<?php

namespace App\Form;

use App\Entity\BloodGroup;
use App\Entity\DonorProfile;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class DonorProfileFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('birthDate', DateType::class, [
                'label' => 'Date de naissance',
                'widget' => 'single_text',
                'attr' => [
                    'max' => (new \DateTimeImmutable('-18 years'))->format('Y-m-d'),
                ],
            ])
            ->add('sex', ChoiceType::class, [
                'label' => 'Sexe',
                'placeholder' => 'Choisir',
                'choices' => [
                    'Masculin' => DonorProfile::SEXE_MASCULIN,
                    'Feminin' => DonorProfile::SEXE_FEMININ,
                    'Autre' => DonorProfile::SEXE_AUTRE,
                ],
            ])
            ->add('phone', TelType::class, [
                'label' => 'Telephone',
                'attr' => [
                    'placeholder' => '+269 ...',
                ],
            ])
            ->add('address', TextareaType::class, [
                'label' => 'Adresse',
                'attr' => [
                    'rows' => 3,
                    'placeholder' => 'Ville, quartier, repere',
                ],
            ])
            ->add('bloodGroup', EntityType::class, [
                'label' => 'Groupe sanguin',
                'class' => BloodGroup::class,
                'choice_label' => 'code',
                'placeholder' => 'Choisir',
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => DonorProfile::class,
        ]);
    }
}
