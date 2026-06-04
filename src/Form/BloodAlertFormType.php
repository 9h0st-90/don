<?php

namespace App\Form;

use App\Entity\BloodAlert;
use App\Entity\BloodGroup;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class BloodAlertFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('bloodGroup', EntityType::class, [
                'label' => 'Groupe sanguin',
                'class' => BloodGroup::class,
                'choice_label' => 'code',
                'placeholder' => 'Choisir un groupe',
            ])
            ->add('message', TextareaType::class, [
                'label' => 'Message',
                'required' => false,
                'attr' => [
                    'rows' => 4,
                    'placeholder' => 'Message optionnel pour les donneurs',
                ],
            ])
            ->add('sendType', ChoiceType::class, [
                'label' => 'Destinataires',
                'choices' => [
                    'Groupe sanguin uniquement' => BloodAlert::SEND_TARGETED,
                    'Tous les donneurs' => BloodAlert::SEND_ALL_DONORS,
                ],
                'expanded' => true,
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => BloodAlert::class,
        ]);
    }
}
