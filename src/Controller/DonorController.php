<?php

namespace App\Controller;

use App\Entity\Donation;
use App\Entity\DonorProfile;
use App\Entity\Engagement;
use App\Entity\Notification;
use App\Entity\User;
use App\Form\DonorProfileFormType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class DonorController extends AbstractController
{
    #[Route('/donneur/inscription', name: 'donor_register', methods: ['GET', 'POST'])]
    public function register(Request $request, EntityManagerInterface $entityManager): Response
    {
        $user = $this->getCurrentUser();

        if ($user->getDonorProfile() instanceof DonorProfile) {
            return $this->redirectToRoute('donor_profile');
        }

        $profile = (new DonorProfile())->setUser($user);
        $form = $this->createForm(DonorProfileFormType::class, $profile);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $user->addRole('ROLE_DONOR');

            $entityManager->persist($profile);
            $entityManager->flush();

            $this->addFlash('success', 'Votre profil donneur a ete cree.');

            return $this->redirectToRoute('donor_profile');
        }

        return $this->render('donor/register.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/donneur/profil', name: 'donor_profile', methods: ['GET', 'POST'])]
    public function profile(Request $request, EntityManagerInterface $entityManager): Response
    {
        $user = $this->getCurrentUser();
        $profile = $user->getDonorProfile();

        if (!$profile instanceof DonorProfile) {
            if ($request->isMethod('POST')) {
                return $this->redirectToRoute('donor_register');
            }

            return $this->render('donor/profile.html.twig', [
                'profile' => null,
                'form' => null,
                'donations' => [],
                'engagements' => [],
                'totalDonations' => 0,
            ]);
        }

        $form = $this->createForm(DonorProfileFormType::class, $profile);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $profile->setUpdatedAt(new \DateTimeImmutable());
            $entityManager->flush();

            $this->addFlash('success', 'Votre profil a ete mis a jour.');

            return $this->redirectToRoute('donor_profile');
        }

        $donations = $entityManager->getRepository(Donation::class)->findBy(
            ['donorProfile' => $profile],
            ['donationDate' => 'DESC']
        );
        $engagements = $entityManager->getRepository(Engagement::class)->findBy(
            ['donorProfile' => $profile],
            ['createdAt' => 'DESC']
        );

        return $this->render('donor/profile.html.twig', [
            'profile' => $profile,
            'form' => $form->createView(),
            'donations' => $donations,
            'engagements' => $engagements,
            'totalDonations' => count($donations),
        ]);
    }

    #[Route('/donneur/historique', name: 'donor_history', methods: ['GET'])]
    public function history(EntityManagerInterface $entityManager): Response
    {
        $profile = $this->getRequiredDonorProfile();
        $donations = $entityManager->getRepository(Donation::class)->findBy(
            ['donorProfile' => $profile],
            ['donationDate' => 'DESC']
        );

        return $this->render('donor/history.html.twig', [
            'profile' => $profile,
            'donations' => $donations,
        ]);
    }

    #[Route('/donneur/notifications', name: 'donor_notifications', methods: ['GET'])]
    public function notifications(EntityManagerInterface $entityManager): Response
    {
        $user = $this->getCurrentUser();
        $notifications = $entityManager->getRepository(Notification::class)->findBy(
            ['recipient' => $user],
            ['createdAt' => 'DESC']
        );

        foreach ($notifications as $notification) {
            $notification->setIsRead(true);
        }

        $entityManager->flush();

        return $this->render('donor/notifications.html.twig', [
            'notifications' => $notifications,
        ]);
    }

    private function getCurrentUser(): User
    {
        $user = $this->getUser();

        if (!$user instanceof User) {
            throw $this->createAccessDeniedException('Vous devez etre connecte.');
        }

        return $user;
    }

    private function getRequiredDonorProfile(): DonorProfile
    {
        $profile = $this->getCurrentUser()->getDonorProfile();

        if (!$profile instanceof DonorProfile) {
            throw $this->createAccessDeniedException('Veuillez d abord creer votre profil donneur.');
        }

        return $profile;
    }

}
