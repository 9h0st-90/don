<?php

namespace App\Controller;

use App\Entity\BloodAlert;
use App\Entity\Donation;
use App\Entity\DonorProfile;
use App\Entity\HealthCenter;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class AdminController extends AbstractController
{
    #[Route('/admin/dashboard', name: 'admin_dashboard', methods: ['GET'])]
    public function dashboard(EntityManagerInterface $entityManager): Response
    {
        $connection = $entityManager->getConnection();
        $monthStart = new \DateTimeImmutable('first day of this month 00:00:00');
        $twelveMonthsAgo = $monthStart->modify('-11 months');

        $totalDonors = (int) $entityManager->createQueryBuilder()
            ->select('COUNT(profile.id)')
            ->from(DonorProfile::class, 'profile')
            ->getQuery()
            ->getSingleScalarResult()
        ;
        $donationsThisMonth = (int) $entityManager->createQueryBuilder()
            ->select('COUNT(donation.id)')
            ->from(Donation::class, 'donation')
            ->andWhere('donation.donationDate >= :monthStart')
            ->setParameter('monthStart', $monthStart)
            ->getQuery()
            ->getSingleScalarResult()
        ;
        $activeAlerts = (int) $entityManager->createQueryBuilder()
            ->select('COUNT(alert.id)')
            ->from(BloodAlert::class, 'alert')
            ->andWhere('alert.status = :status')
            ->setParameter('status', BloodAlert::STATUS_ACTIVE)
            ->getQuery()
            ->getSingleScalarResult()
        ;
        $centersCount = (int) $entityManager->createQueryBuilder()
            ->select('COUNT(center.id)')
            ->from(HealthCenter::class, 'center')
            ->getQuery()
            ->getSingleScalarResult()
        ;
        $totalUsers = (int) $entityManager->createQueryBuilder()
            ->select('COUNT(u.id)')
            ->from(User::class, 'u')
            ->getQuery()
            ->getSingleScalarResult()
        ;
        $totalDonations = (int) $entityManager->createQueryBuilder()
            ->select('COUNT(donation.id)')
            ->from(Donation::class, 'donation')
            ->getQuery()
            ->getSingleScalarResult()
        ;

        $donationsRows = $connection->fetchAllAssociative(
            "SELECT DATE_FORMAT(donation_date, '%Y-%m') AS month_key, COUNT(id) AS total
             FROM donation
             WHERE donation_date >= :start
             GROUP BY month_key
             ORDER BY month_key ASC",
            ['start' => $twelveMonthsAgo->format('Y-m-d')]
        );
        $donationsByMonth = array_column($donationsRows, 'total', 'month_key');
        $monthLabels = [];
        $monthValues = [];
        for ($i = 0; $i < 12; $i++) {
            $month = $twelveMonthsAgo->modify(sprintf('+%d months', $i));
            $key = $month->format('Y-m');
            $monthLabels[] = $month->format('m/Y');
            $monthValues[] = (int) ($donationsByMonth[$key] ?? 0);
        }

        $bloodGroupRows = $connection->fetchAllAssociative(
            'SELECT bg.code AS code, COUNT(dp.id) AS total
             FROM blood_group bg
             LEFT JOIN donor_profile dp ON dp.blood_group_id = bg.id
             GROUP BY bg.id, bg.code
             ORDER BY bg.code ASC'
        );

        $centers = $entityManager->getRepository(HealthCenter::class)->findBy([], ['name' => 'ASC']);
        $centerMarkers = array_map(static function (HealthCenter $center): array {
            return [
                'name' => $center->getName(),
                'address' => $center->getAddress(),
                'phone' => $center->getPhone(),
                'latitude' => $center->getLatitude(),
                'longitude' => $center->getLongitude(),
            ];
        }, array_values(array_filter($centers, static fn (HealthCenter $center): bool => $center->getLatitude() !== null && $center->getLongitude() !== null)));

        return $this->render('admin/dashboard.html.twig', [
            'totalUsers' => $totalUsers,
            'totalDonors' => $totalDonors,
            'totalDonations' => $totalDonations,
            'donationsThisMonth' => $donationsThisMonth,
            'activeAlerts' => $activeAlerts,
            'centersCount' => $centersCount,
            'monthLabels' => $monthLabels,
            'monthValues' => $monthValues,
            'bloodGroupLabels' => array_column($bloodGroupRows, 'code'),
            'bloodGroupValues' => array_map('intval', array_column($bloodGroupRows, 'total')),
            'centerMarkers' => $centerMarkers,
            'centers' => $centers,
            'users' => $entityManager->getRepository(User::class)->findBy([], ['createdAt' => 'DESC'], 8),
            'alerts' => $entityManager->getRepository(BloodAlert::class)->findBy(['status' => BloodAlert::STATUS_ACTIVE], ['createdAt' => 'DESC'], 8),
        ]);
    }

    #[Route('/admin/utilisateurs', name: 'admin_users', methods: ['GET'])]
    public function users(EntityManagerInterface $entityManager): Response
    {
        return $this->render('admin/users.html.twig', [
            'users' => $entityManager->getRepository(User::class)->findBy([], ['createdAt' => 'DESC']),
        ]);
    }

    #[Route('/admin/utilisateurs/{id}/toggle', name: 'admin_user_toggle', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function toggleUser(int $id, Request $request, EntityManagerInterface $entityManager): Response
    {
        $user = $entityManager->getRepository(User::class)->find($id);

        if (!$user instanceof User) {
            throw $this->createNotFoundException('Utilisateur introuvable.');
        }

        if (!$this->isCsrfTokenValid('admin_user_toggle_'.$user->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $user->setIsActive(!$user->isActive());
        $entityManager->flush();

        $this->addFlash('success', 'Statut utilisateur mis a jour.');

        return $this->redirectToRoute('admin_users');
    }

    #[Route('/admin/centres', name: 'admin_centers', methods: ['GET'])]
    public function centers(EntityManagerInterface $entityManager): Response
    {
        return $this->render('admin/centers.html.twig', [
            'centers' => $entityManager->getRepository(HealthCenter::class)->findBy([], ['name' => 'ASC']),
            'form' => null,
        ]);
    }

    #[Route('/admin/centres/new', name: 'admin_center_new', methods: ['GET', 'POST'])]
    public function newCenter(Request $request, EntityManagerInterface $entityManager): Response
    {
        $center = new HealthCenter();
        $form = $this->createFormBuilder($center)
            ->add('name', TextType::class, ['label' => 'Nom'])
            ->add('address', TextType::class, ['label' => 'Adresse'])
            ->add('phone', TelType::class, ['label' => 'Telephone', 'required' => false])
            ->add('latitude', NumberType::class, ['label' => 'Latitude'])
            ->add('longitude', NumberType::class, ['label' => 'Longitude'])
            ->getForm()
        ;
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $center->setIsActive(true);
            $entityManager->persist($center);
            $entityManager->flush();

            $this->addFlash('success', 'Centre cree avec succes.');

            return $this->redirectToRoute('admin_centers');
        }

        return $this->render('admin/centers.html.twig', [
            'centers' => $entityManager->getRepository(HealthCenter::class)->findBy([], ['name' => 'ASC']),
            'form' => $form->createView(),
        ]);
    }
}
