<?php

namespace App\DataFixtures;

use App\Entity\BloodGroup;
use App\Entity\HealthCenter;
use App\Entity\QuizQuestion;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    private UserPasswordHasherInterface $passwordHasher;

    public function __construct(UserPasswordHasherInterface $passwordHasher)
    {
        $this->passwordHasher = $passwordHasher;
    }

    public function load(ObjectManager $manager): void
    {
        $this->loadBloodGroups($manager);
        $this->loadQuizQuestions($manager);
        $this->loadHealthCenters($manager);
        $this->loadSuperAdmin($manager);

        $manager->flush();
    }

    private function loadBloodGroups(ObjectManager $manager): void
    {
        foreach (['O+', 'O-', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-'] as $code) {
            $bloodGroup = (new BloodGroup())
                ->setCode($code)
                ->setLabel('Groupe '.$code)
            ;

            $manager->persist($bloodGroup);
        }
    }

    private function loadQuizQuestions(ObjectManager $manager): void
    {
        $questions = [
            [
                'question' => 'Avez-vous donne du sang dans les 3 derniers mois ?',
                'expectedAnswer' => false,
                'explanation' => 'Vous devez attendre au moins 3 mois entre deux dons de sang.',
            ],
            [
                'question' => 'Votre age est-il entre 18 et 70 ans ?',
                'expectedAnswer' => true,
                'explanation' => 'Le don de sang est reserve aux personnes agees de 18 a 70 ans.',
            ],
            [
                'question' => 'Pesez-vous plus de 50 kg ?',
                'expectedAnswer' => true,
                'explanation' => 'Un poids superieur a 50 kg est requis pour donner son sang.',
            ],
            [
                'question' => 'Avez-vous eu une maladie infectieuse recemment ?',
                'expectedAnswer' => false,
                'explanation' => 'Une maladie infectieuse recente peut presenter un risque pour le donneur ou le receveur.',
            ],
            [
                'question' => 'Avez-vous deja ete transfuse(e) ?',
                'expectedAnswer' => false,
                'explanation' => 'Une transfusion anterieure necessite un avis medical avant tout don.',
            ],
        ];

        foreach ($questions as $position => $data) {
            $question = (new QuizQuestion())
                ->setQuestion($data['question'])
                ->setExpectedAnswer($data['expectedAnswer'])
                ->setExplanation($data['explanation'])
                ->setPosition($position + 1)
                ->setIsActive(true)
            ;

            $manager->persist($question);
        }
    }

    private function loadHealthCenters(ObjectManager $manager): void
    {
        $centers = [
            [
                'name' => 'El Maarouf',
                'address' => 'Moroni, Comores',
                'latitude' => -11.6948,
                'longitude' => 43.2545,
            ],
            [
                'name' => 'Sante Militaire',
                'address' => 'Moroni, Comores',
                'latitude' => -11.7040,
                'longitude' => 43.2569,
            ],
            [
                'name' => 'Monpera',
                'address' => 'Moroni, Comores',
                'latitude' => -11.7083,
                'longitude' => 43.2531,
            ],
        ];

        foreach ($centers as $data) {
            $center = (new HealthCenter())
                ->setName($data['name'])
                ->setAddress($data['address'])
                ->setLatitude($data['latitude'])
                ->setLongitude($data['longitude'])
                ->setIsActive(true)
            ;

            $manager->persist($center);
        }
    }

    private function loadSuperAdmin(ObjectManager $manager): void
    {
        $admin = (new User())
            ->setFirstName('Super')
            ->setLastName('Admin')
            ->setEmail('admin@damuone.km')
            ->setRoles(['ROLE_SUPER_ADMIN'])
            ->setIsActive(true)
        ;

        $admin->setPassword($this->passwordHasher->hashPassword($admin, 'Admin1234!'));

        $manager->persist($admin);
    }
}
