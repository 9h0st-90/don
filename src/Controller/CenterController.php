<?php

namespace App\Controller;

use App\Entity\BloodAlert;
use App\Entity\Doctor;
use App\Entity\Donation;
use App\Entity\DonorProfile;
use App\Entity\Engagement;
use App\Entity\HealthCenter;
use App\Entity\Notification;
use App\Entity\User;
use App\Form\BloodAlertFormType;
use App\Form\DonationFormType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Annotation\Route;

class CenterController extends AbstractController
{
    #[Route('/centre/dashboard', name: 'center_dashboard', methods: ['GET'])]
    public function dashboard(EntityManagerInterface $entityManager): Response
    {
        $center = $this->getCurrentHealthCenter($entityManager);

        $activeAlertsCount = (int) $entityManager->createQueryBuilder()
            ->select('COUNT(alert.id)')
            ->from(BloodAlert::class, 'alert')
            ->andWhere('alert.healthCenter = :center')
            ->andWhere('alert.status = :status')
            ->setParameter('center', $center)
            ->setParameter('status', BloodAlert::STATUS_ACTIVE)
            ->getQuery()
            ->getSingleScalarResult()
        ;

        $unseenEngagementsCount = (int) $entityManager->createQueryBuilder()
            ->select('COUNT(engagement.id)')
            ->from(Engagement::class, 'engagement')
            ->join('engagement.bloodAlert', 'alert')
            ->andWhere('alert.healthCenter = :center')
            ->andWhere('engagement.seenByCenter = false')
            ->setParameter('center', $center)
            ->getQuery()
            ->getSingleScalarResult()
        ;

        $recentEngagements = $entityManager->createQueryBuilder()
            ->select('engagement', 'donorProfile', 'donorUser', 'alert', 'bloodGroup')
            ->from(Engagement::class, 'engagement')
            ->join('engagement.donorProfile', 'donorProfile')
            ->join('donorProfile.user', 'donorUser')
            ->join('engagement.bloodAlert', 'alert')
            ->join('alert.bloodGroup', 'bloodGroup')
            ->andWhere('alert.healthCenter = :center')
            ->setParameter('center', $center)
            ->orderBy('engagement.createdAt', 'DESC')
            ->setMaxResults(5)
            ->getQuery()
            ->getResult()
        ;

        $activeAlerts = $entityManager->getRepository(BloodAlert::class)->findBy(
            ['healthCenter' => $center, 'status' => BloodAlert::STATUS_ACTIVE],
            ['createdAt' => 'DESC'],
            6
        );
        $donorProfiles = $this->findDonorProfilesLinkedToCenter($center, $entityManager);
        $donations = $entityManager->getRepository(Donation::class)->findBy(
            ['healthCenter' => $center],
            ['donationDate' => 'DESC', 'createdAt' => 'DESC'],
            6
        );
        $donationsCount = (int) $entityManager->createQueryBuilder()
            ->select('COUNT(donation.id)')
            ->from(Donation::class, 'donation')
            ->andWhere('donation.healthCenter = :center')
            ->setParameter('center', $center)
            ->getQuery()
            ->getSingleScalarResult()
        ;

        return $this->render('center/dashboard.html.twig', [
            'center' => $center,
            'activeAlertsCount' => $activeAlertsCount,
            'unseenEngagementsCount' => $unseenEngagementsCount,
            'recentEngagements' => $recentEngagements,
            'activeAlerts' => $activeAlerts,
            'donorProfiles' => array_slice($donorProfiles, 0, 6),
            'donorsCount' => count($donorProfiles),
            'donations' => $donations,
            'donationsCount' => $donationsCount,
        ]);
    }

    #[Route('/centre/donneurs', name: 'center_donors', methods: ['GET'])]
    public function donors(EntityManagerInterface $entityManager): Response
    {
        $center = $this->getCurrentHealthCenter($entityManager);

        return $this->render('center/donors.html.twig', [
            'center' => $center,
            'donorProfiles' => $this->findDonorProfilesLinkedToCenter($center, $entityManager),
        ]);
    }

    #[Route('/centre/alertes', name: 'center_alerts', methods: ['GET'])]
    public function alerts(EntityManagerInterface $entityManager): Response
    {
        $center = $this->getCurrentHealthCenter($entityManager);
        $alerts = $entityManager->getRepository(BloodAlert::class)->findBy(
            ['healthCenter' => $center],
            ['createdAt' => 'DESC']
        );

        return $this->render('center/alerts.html.twig', [
            'center' => $center,
            'alerts' => $alerts,
        ]);
    }

    #[Route('/centre/alertes/new', name: 'center_alert_new', methods: ['GET', 'POST'])]
    public function newAlert(Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('ROLE_CENTER_ADMIN');

        $center = $this->getCurrentHealthCenter($entityManager);
        $user = $this->getCurrentUser();
        $alert = (new BloodAlert())
            ->setHealthCenter($center)
            ->setCreatedBy($user)
            ->setStatus(BloodAlert::STATUS_ACTIVE)
        ;

        $form = $this->createForm(BloodAlertFormType::class, $alert);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($alert);

            $donorProfiles = $this->findTargetedDonorProfiles($alert, $entityManager);
            foreach ($donorProfiles as $donorProfile) {
                if (!$donorProfile->getUser() instanceof User) {
                    continue;
                }

                $notification = (new Notification())
                    ->setRecipient($donorProfile->getUser())
                    ->setBloodAlert($alert)
                    ->setType(Notification::TYPE_ALERT)
                    ->setTitle('Nouvelle alerte '.$alert->getBloodGroup()->getCode())
                    ->setMessage($center->getName().' recherche des donneurs '.$alert->getBloodGroup()->getCode().'.')
                ;

                $entityManager->persist($notification);
            }

            $entityManager->flush();

            $this->addFlash('success', sprintf('Alerte creee. %d donneur(s) notifie(s).', count($donorProfiles)));

            return $this->redirectToRoute('center_alerts');
        }

        return $this->render('center/alert_new.html.twig', [
            'center' => $center,
            'form' => $form->createView(),
        ]);
    }

    #[Route('/centre/alertes/{id}/resoudre', name: 'center_alert_resolve', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function resolveAlert(int $id, Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('ROLE_CENTER_ADMIN');

        $center = $this->getCurrentHealthCenter($entityManager);
        $alert = $entityManager->getRepository(BloodAlert::class)->find($id);

        if (!$alert instanceof BloodAlert || $alert->getHealthCenter()?->getId() !== $center->getId()) {
            throw $this->createNotFoundException('Alerte introuvable pour ce centre.');
        }

        if (!$this->isCsrfTokenValid('center_alert_resolve_'.$alert->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $alert->setStatus(BloodAlert::STATUS_RESOLVED);
        $alert->setResolvedAt(new \DateTimeImmutable());
        $entityManager->flush();

        $this->addFlash('success', 'Alerte marquee comme resolue.');

        return $this->redirectToRoute('center_alerts');
    }

    #[Route('/centre/engagements', name: 'center_engagements', methods: ['GET'])]
    public function engagements(EntityManagerInterface $entityManager): Response
    {
        $center = $this->getCurrentHealthCenter($entityManager);

        $engagements = $entityManager->createQueryBuilder()
            ->select('engagement', 'donorProfile', 'donorUser', 'alert', 'bloodGroup')
            ->from(Engagement::class, 'engagement')
            ->join('engagement.donorProfile', 'donorProfile')
            ->join('donorProfile.user', 'donorUser')
            ->join('engagement.bloodAlert', 'alert')
            ->join('alert.bloodGroup', 'bloodGroup')
            ->andWhere('alert.healthCenter = :center')
            ->setParameter('center', $center)
            ->orderBy('engagement.createdAt', 'DESC')
            ->getQuery()
            ->getResult()
        ;

        return $this->render('center/engagements.html.twig', [
            'center' => $center,
            'engagements' => $engagements,
        ]);
    }

    #[Route('/centre/engagements/{id}/vu', name: 'center_engagement_seen', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function markEngagementAsSeen(int $id, Request $request, EntityManagerInterface $entityManager): Response
    {
        $center = $this->getCurrentHealthCenter($entityManager);
        $engagement = $entityManager->getRepository(Engagement::class)->find($id);

        if (!$engagement instanceof Engagement || $engagement->getBloodAlert()?->getHealthCenter() !== $center) {
            throw $this->createNotFoundException('Engagement introuvable pour ce centre.');
        }

        if (!$this->isCsrfTokenValid('center_engagement_seen_'.$engagement->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $engagement->markAsSeenByCenter();
        $entityManager->flush();

        $this->addFlash('success', 'Engagement marque comme vu.');

        return $this->redirect($request->headers->get('referer') ?: $this->generateUrl('center_dashboard'));
    }

    #[Route('/centre/dons/new', name: 'center_donation_new', methods: ['GET', 'POST'])]
    public function newDonation(Request $request, EntityManagerInterface $entityManager): Response
    {
        $center = $this->getCurrentHealthCenter($entityManager);
        $doctor = $this->getCurrentUser()->getDoctor();
        $donorProfiles = $this->findDonorProfilesEngagedOnActiveAlerts($center, $entityManager);

        $donation = (new Donation())
            ->setHealthCenter($center)
            ->setDoctor($doctor)
            ->setDonationDate(new \DateTimeImmutable())
        ;

        $form = $this->createForm(DonationFormType::class, $donation, [
            'donor_profiles' => $donorProfiles,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if (!$donation->getDonorProfile() instanceof DonorProfile) {
                $this->addFlash('error', 'Veuillez choisir un donneur.');

                return $this->redirectToRoute('center_donation_new');
            }

            $donation->setHealthCenter($center);
            $donation->setDoctor($doctor);
            $donation->getDonorProfile()->setLastDonationDate($donation->getDonationDate());

            $entityManager->persist($donation);
            $entityManager->flush();

            $this->addFlash('success', 'Don enregistre avec succes.');

            return $this->redirectToRoute('center_dashboard');
        }

        return $this->render('center/donations.html.twig', [
            'center' => $center,
            'form' => $form->createView(),
            'donorProfiles' => $donorProfiles,
        ]);
    }

    #[Route('/centre/equipe', name: 'center_team', methods: ['GET'])]
    public function team(EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('ROLE_CENTER_ADMIN');

        $center = $this->getCurrentHealthCenter($entityManager);
        $doctors = $entityManager->getRepository(Doctor::class)->findBy(
            ['healthCenter' => $center],
            ['createdAt' => 'DESC']
        );

        return $this->render('center/team.html.twig', [
            'center' => $center,
            'doctors' => $doctors,
            'form' => null,
        ]);
    }

    #[Route('/centre/equipe/new', name: 'center_team_new', methods: ['GET', 'POST'])]
    public function newTeamMember(
        Request $request,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_CENTER_ADMIN');

        $center = $this->getCurrentHealthCenter($entityManager);
        $doctors = $entityManager->getRepository(Doctor::class)->findBy(
            ['healthCenter' => $center],
            ['createdAt' => 'DESC']
        );

        $form = $this->createFormBuilder()
            ->add('firstName', TextType::class, [
                'label' => 'Prenom',
            ])
            ->add('lastName', TextType::class, [
                'label' => 'Nom',
            ])
            ->add('email', EmailType::class, [
                'label' => 'Email',
            ])
            ->add('plainPassword', RepeatedType::class, [
                'type' => PasswordType::class,
                'invalid_message' => 'Les mots de passe ne correspondent pas.',
                'first_options' => ['label' => 'Mot de passe'],
                'second_options' => ['label' => 'Confirmation'],
            ])
            ->add('licenseNumber', TextType::class, [
                'label' => 'Numero professionnel',
                'required' => false,
            ])
            ->getForm()
        ;
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();

            $user = (new User())
                ->setFirstName($data['firstName'])
                ->setLastName($data['lastName'])
                ->setEmail($data['email'])
                ->setRoles(['ROLE_DOCTOR'])
                ->setIsActive(true)
            ;
            $user->setPassword($passwordHasher->hashPassword($user, $data['plainPassword']));

            $doctor = (new Doctor())
                ->setUser($user)
                ->setHealthCenter($center)
                ->setLicenseNumber($data['licenseNumber'] ?: null)
                ->setIsActive(true)
            ;

            $entityManager->persist($user);
            $entityManager->persist($doctor);
            $entityManager->flush();

            $this->addFlash('success', 'Preleveur ajoute avec succes.');

            return $this->redirectToRoute('center_team');
        }

        return $this->render('center/team.html.twig', [
            'center' => $center,
            'doctors' => $doctors,
            'form' => $form->createView(),
        ]);
    }

    private function getCurrentHealthCenter(EntityManagerInterface $entityManager): HealthCenter
    {
        $user = $this->getUser();

        if (!$user instanceof User) {
            throw $this->createAccessDeniedException('Vous devez etre connecte.');
        }

        if ($user->getDoctor()?->getHealthCenter() instanceof HealthCenter) {
            return $user->getDoctor()->getHealthCenter();
        }

        $createdAlert = $entityManager->getRepository(BloodAlert::class)->findOneBy(
            ['createdBy' => $user],
            ['createdAt' => 'DESC']
        );

        if ($createdAlert instanceof BloodAlert && $createdAlert->getHealthCenter() instanceof HealthCenter) {
            return $createdAlert->getHealthCenter();
        }

        throw $this->createAccessDeniedException('Votre compte centre n est rattache a aucun etablissement.');
    }

    private function getCurrentUser(): User
    {
        $user = $this->getUser();

        if (!$user instanceof User) {
            throw $this->createAccessDeniedException('Vous devez etre connecte.');
        }

        return $user;
    }

    private function getCurrentDoctor(): Doctor
    {
        $doctor = $this->getCurrentUser()->getDoctor();

        if (!$doctor instanceof Doctor) {
            throw $this->createAccessDeniedException('Votre compte doit etre rattache a un profil medecin/preleveur.');
        }

        return $doctor;
    }

    /**
     * @return DonorProfile[]
     */
    private function findTargetedDonorProfiles(BloodAlert $alert, EntityManagerInterface $entityManager): array
    {
        if ($alert->getSendType() === BloodAlert::SEND_TARGETED) {
            return $entityManager->getRepository(DonorProfile::class)->findBy([
                'bloodGroup' => $alert->getBloodGroup(),
            ]);
        }

        return $entityManager->getRepository(DonorProfile::class)->findAll();
    }

    /**
     * @return DonorProfile[]
     */
    private function findDonorProfilesEngagedOnActiveAlerts(HealthCenter $center, EntityManagerInterface $entityManager): array
    {
        return $entityManager->createQueryBuilder()
            ->select('DISTINCT donorProfile', 'donorUser', 'bloodGroup')
            ->from(DonorProfile::class, 'donorProfile')
            ->join('donorProfile.user', 'donorUser')
            ->join('donorProfile.bloodGroup', 'bloodGroup')
            ->join('donorProfile.engagements', 'engagement')
            ->join('engagement.bloodAlert', 'alert')
            ->andWhere('alert.healthCenter = :center')
            ->andWhere('alert.status = :status')
            ->setParameter('center', $center)
            ->setParameter('status', BloodAlert::STATUS_ACTIVE)
            ->orderBy('donorUser.lastName', 'ASC')
            ->addOrderBy('donorUser.firstName', 'ASC')
            ->getQuery()
            ->getResult()
        ;
    }

    /**
     * @return DonorProfile[]
     */
    private function findDonorProfilesLinkedToCenter(HealthCenter $center, EntityManagerInterface $entityManager): array
    {
        $profilesById = [];

        $engagedProfiles = $entityManager->createQueryBuilder()
            ->select('DISTINCT donorProfile', 'donorUser', 'bloodGroup')
            ->from(DonorProfile::class, 'donorProfile')
            ->join('donorProfile.user', 'donorUser')
            ->join('donorProfile.bloodGroup', 'bloodGroup')
            ->join('donorProfile.engagements', 'engagement')
            ->join('engagement.bloodAlert', 'alert')
            ->andWhere('alert.healthCenter = :center')
            ->setParameter('center', $center)
            ->orderBy('donorUser.lastName', 'ASC')
            ->addOrderBy('donorUser.firstName', 'ASC')
            ->getQuery()
            ->getResult()
        ;

        foreach ($engagedProfiles as $profile) {
            $profilesById[$profile->getId()] = $profile;
        }

        $donationProfiles = $entityManager->createQueryBuilder()
            ->select('DISTINCT donorProfile', 'donorUser', 'bloodGroup')
            ->from(DonorProfile::class, 'donorProfile')
            ->join('donorProfile.user', 'donorUser')
            ->join('donorProfile.bloodGroup', 'bloodGroup')
            ->join('donorProfile.donations', 'donation')
            ->andWhere('donation.healthCenter = :center')
            ->setParameter('center', $center)
            ->getQuery()
            ->getResult()
        ;

        foreach ($donationProfiles as $profile) {
            $profilesById[$profile->getId()] = $profile;
        }

        return array_values($profilesById);
    }
}
