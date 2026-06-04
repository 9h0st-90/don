<?php

namespace App\Form;

use App\Entity\Donation;
use App\Entity\DonorProfile;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class DonationFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('donorProfile', EntityType::class, [
                'label' => 'Donneur',
                'class' => DonorProfile::class,
                'choices' => $options['donor_profiles'],
                'choice_label' => static function (DonorProfile $profile): string {
                    return sprintf(
                        '%s - %s - %s',
                        $profile->getUser()?->getFullName(),
                        $profile->getBloodGroup()?->getCode(),
                        $profile->getPhone()
                    );
                },
                'placeholder' => 'Choisir un donneur engage',
            ])
            ->add('donationDate', DateType::class, [
                'label' => 'Date du don',
                'widget' => 'single_text',
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Donation::class,
            'donor_profiles' => [],
        ]);

        $resolver->setAllowedTypes('donor_profiles', 'array');
    }
}
