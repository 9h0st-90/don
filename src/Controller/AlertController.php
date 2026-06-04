<?php

namespace App\Controller;

use App\Entity\BloodAlert;
use App\Entity\DonorProfile;
use App\Entity\Engagement;
use App\Entity\Notification;
use App\Entity\QuizQuestion;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class AlertController extends AbstractController
{
    #[Route('/alertes', name: 'alert_list', methods: ['GET'])]
    public function list(EntityManagerInterface $entityManager): Response
    {
        $alerts = $entityManager->getRepository(BloodAlert::class)->findBy(
            ['status' => BloodAlert::STATUS_ACTIVE],
            ['createdAt' => 'DESC']
        );

        return $this->render('alert/list.html.twig', [
            'alerts' => $alerts,
        ]);
    }

    #[Route('/alertes/{id}', name: 'alert_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(int $id, EntityManagerInterface $entityManager): Response
    {
        $alert = $this->getActiveAlert($id, $entityManager);

        return $this->render('alert/show.html.twig', [
            'alert' => $alert,
            'alreadyEngaged' => $this->getCurrentDonorProfile() instanceof DonorProfile
                ? $this->hasExistingEngagement($this->getCurrentDonorProfile(), $alert, $entityManager)
                : false,
        ]);
    }

    #[Route('/alertes/{id}/quiz', name: 'alert_quiz', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function quiz(int $id, Request $request, EntityManagerInterface $entityManager): Response
    {
        $user = $this->getCurrentUser();

        if (!$this->isGranted('ROLE_DONOR') || !$user->getDonorProfile() instanceof DonorProfile) {
            $this->addFlash('error', 'Veuillez d abord completer votre profil donneur.');

            return $this->redirectToRoute('donor_register');
        }

        $profile = $user->getDonorProfile();
        $alert = $this->getActiveAlert($id, $entityManager);
        $questions = $entityManager->getRepository(QuizQuestion::class)->findBy(
            ['isActive' => true],
            ['position' => 'ASC']
        );
        $errors = [];
        $canEngage = $request->getSession()->get($this->getQuizSessionKey($alert), false);

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('quiz_alert_'.$alert->getId(), (string) $request->request->get('_token'))) {
                throw $this->createAccessDeniedException('Jeton CSRF invalide.');
            }

            if (!$profile->peutDonner()) {
                $errors[] = 'Vous devez attendre trois mois apres votre dernier don avant de vous engager.';
            }

            foreach ($questions as $question) {
                $submittedAnswer = $request->request->get('question_'.$question->getId());

                if ($submittedAnswer === null) {
                    $errors[] = 'Veuillez repondre a toutes les questions.';
                    break;
                }

                $answer = $submittedAnswer === '1';

                if ($answer !== $question->getExpectedAnswer()) {
                    $errors[] = $question->getExplanation() ?: 'Une reponse indique que vous n etes pas eligible pour ce don.';
                }
            }

            $errors = array_values(array_unique($errors));
            $canEngage = count($errors) === 0;

            if ($canEngage) {
                $request->getSession()->set($this->getQuizSessionKey($alert), true);
                $this->addFlash('success', 'Quiz valide. Vous pouvez confirmer votre engagement.');
            } else {
                $request->getSession()->remove($this->getQuizSessionKey($alert));
            }
        }

        return $this->render('alert/quiz.html.twig', [
            'alert' => $alert,
            'questions' => $questions,
            'errors' => $errors,
            'canEngage' => $canEngage,
            'alreadyEngaged' => $this->hasExistingEngagement($profile, $alert, $entityManager),
        ]);
    }

    #[Route('/alertes/{id}/engagement', name: 'alert_engage', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function engage(int $id, Request $request, EntityManagerInterface $entityManager): Response
    {
        $user = $this->getCurrentUser();

        if (!$this->isGranted('ROLE_DONOR') || !$user->getDonorProfile() instanceof DonorProfile) {
            $this->addFlash('error', 'Veuillez d abord completer votre profil donneur.');

            return $this->redirectToRoute('donor_register');
        }

        $profile = $user->getDonorProfile();
        $alert = $this->getActiveAlert($id, $entityManager);

        if (!$this->isCsrfTokenValid('engage_alert_'.$alert->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        if (!$request->getSession()->get($this->getQuizSessionKey($alert), false)) {
            $this->addFlash('error', 'Vous devez valider le quiz d eligibilite avant de vous engager.');

            return $this->redirectToRoute('alert_quiz', ['id' => $alert->getId()]);
        }

        if ($this->hasExistingEngagement($profile, $alert, $entityManager)) {
            $this->addFlash('error', 'Vous vous etes deja engage sur cette alerte.');

            return $this->redirectToRoute('alert_show', ['id' => $alert->getId()]);
        }

        $engagement = (new Engagement())
            ->setDonorProfile($profile)
            ->setBloodAlert($alert)
            ->setStatus(Engagement::STATUS_PENDING)
        ;

        $entityManager->persist($engagement);

        if ($alert->getCreatedBy() instanceof User) {
            $notification = (new Notification())
                ->setRecipient($alert->getCreatedBy())
                ->setBloodAlert($alert)
                ->setType(Notification::TYPE_ENGAGEMENT)
                ->setTitle('Nouvel engagement')
                ->setMessage($profile->getUser()->getFullName().' s est engage pour une alerte '.$alert->getBloodGroup()->getCode().' au centre '.$alert->getHealthCenter()->getName().'.')
            ;

            $entityManager->persist($notification);
        }

        $entityManager->flush();
        $request->getSession()->remove($this->getQuizSessionKey($alert));

        $this->addFlash('success', 'Votre engagement a ete enregistre avec succes.');

        return $this->redirectToRoute('donor_profile');
    }

    private function getCurrentUser(): User
    {
        $user = $this->getUser();

        if (!$user instanceof User) {
            throw $this->createAccessDeniedException('Vous devez etre connecte.');
        }

        return $user;
    }

    private function getCurrentDonorProfile(): ?DonorProfile
    {
        $user = $this->getUser();

        if (!$user instanceof User) {
            return null;
        }

        return $user->getDonorProfile();
    }

    private function getActiveAlert(int $id, EntityManagerInterface $entityManager): BloodAlert
    {
        $alert = $entityManager->getRepository(BloodAlert::class)->findOneBy([
            'id' => $id,
            'status' => BloodAlert::STATUS_ACTIVE,
        ]);

        if (!$alert instanceof BloodAlert) {
            throw $this->createNotFoundException('Alerte introuvable ou deja resolue.');
        }

        return $alert;
    }

    private function hasExistingEngagement(?DonorProfile $profile, BloodAlert $alert, EntityManagerInterface $entityManager): bool
    {
        if (!$profile instanceof DonorProfile) {
            return false;
        }

        return $entityManager->getRepository(Engagement::class)->findOneBy([
            'donorProfile' => $profile,
            'bloodAlert' => $alert,
        ]) instanceof Engagement;
    }

    private function getQuizSessionKey(BloodAlert $alert): string
    {
        return 'quiz_alert_'.$alert->getId().'_validated';
    }
}
