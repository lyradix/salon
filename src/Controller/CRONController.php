<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\JsonResponse;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use App\Entity\User;
use App\Entity\Turnover;
use App\Repository\TurnoverRepository;
use App\Repository\UserRepository;

class CRONController extends AbstractController
{
    #[Route('/cron/remind-missing-ca', name: 'cron_remind_missing_ca')]
    public function remindMissingCA(
        EntityManagerInterface $em,
        MailerInterface $mailer,
        UserRepository $userRepository,
        TurnoverRepository $turnoverRepository
    ): Response {
        $now = new \DateTimeImmutable();
        
        // Si on est avant le 5 du mois, on ne fait rien
        if ((int)$now->format('d') < 5) {
            return new JsonResponse(['status' => 'skipped', 'message' => 'Too early in the month']);
        }

        // Récupère tous les utilisateurs
        $users = $userRepository->findAll();
        $lastMonth = (clone $now)->modify('first day of last month');
        $year = (int)$lastMonth->format('Y');
        $month = (int)$lastMonth->format('m');

        $missingUsers = [];
        foreach ($users as $user) {
            // Vérifie si l'utilisateur a saisi un CA pour le mois précédent
            $turnover = $turnoverRepository->findOneBy([
                'user' => $user,
                'date' => $lastMonth,
            ]);
            
            if (!$turnover) {
                $missingUsers[] = $user;
            }
        }

        // Envoie le mail de rappel
        foreach ($missingUsers as $user) {
            $email = (new Email())
                ->from('noreply@salon-app.com')
                ->to($user->getEmail())
                ->subject('Rappel : saisie de chiffre d\'affaires manquante')
                ->text('Bonjour, vous n\'avez pas saisi votre chiffre d\'affaires pour le mois précédent. Merci de le faire rapidement.');

            $mailer->send($email);
        }

        return new JsonResponse([
            'status' => 'done',
            'count' => count($missingUsers),
            'month' => $lastMonth->format('Y-m')
        ]);
    }
}
namespace App\Controller;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\JsonResponse;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\CommentRepository;
use App\Entity\Conference;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;

// Tâche CRON (ou autre scheduler) qui envoie un rappel par mail aux utilisateurs n’ayant pas saisi
// de CA pour le mois précédent (à partir du 5 du mois par exemple)

#[Route('/cron/remind-missing-ca', name: 'cron_remind_missing_ca')]
public function remindMissingCA(EntityManagerInterface $em, \Swift_Mailer $mailer): Response
{
    $now = new \DateTimeImmutable();
    // Si on est avant le 5 du mois, on ne fait rien
    if ((int)$now->format('d') < 5) {
        return new JsonResponse(['status' => 'skipped']);
    }

    // Récupère tous les utilisateurs
    $users = $em->getRepository(\App\Entity\User::class)->findAll();
    $lastMonth = (clone $now)->modify('first day of last month');
    $year = (int)$lastMonth->format('Y');
    $month = (int)$lastMonth->format('m');

    $missingUsers = [];
    foreach ($users as $user) {
        // Vérifie si l'utilisateur a saisi un CA pour le mois précédent
        $ca = $em->getRepository(\App\Entity\CA::class)->findOneBy([
            'user' => $user,
            'year' => $year,
            'month' => $month,
        ]);
        if (!$ca) {
            $missingUsers[] = $user;
        }
    }

    // Envoie le mail de rappel
    foreach ($missingUsers as $user) {
        $message = (new \Swift_Message('Rappel : saisie de CA manquante'))
            ->setFrom('noreply@votreapp.com')
            ->setTo($user->getEmail())
            ->setBody('Bonjour, vous n\'avez pas saisi votre chiffre d\'affaires pour le mois précédent. Merci de le faire rapidement.', 'text/plain');
        $mailer->send($message);
    }

    return new JsonResponse(['status' => 'done', 'count' => count($missingUsers)]);
}
