<?php

namespace App\Controller;

use App\Entity\User;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
// use Symfony\Component\Mailer\MailerInterface;
// use Symfony\Component\Mime\Email;

final class RegistrationController extends AbstractController
{
    // JSON data : email, password (plain text)
    #[Route('/api/register', name: 'app_register', methods: ['POST'])]
    public function register(EntityManagerInterface $em, TokenStorageInterface $tokenStorage): JsonResponse
    {
        $data = json_decode(file_get_contents('php://input'), true);
        $email = $data['email'] ?? null;
        $password = $data['password'] ?? null;  

        if (!$email || !$password) {
            return new JsonResponse(['message' => 'Email and password are required'], Response::HTTP_BAD_REQUEST);
        }

        // Check if user already exists
        $existingUser = $em->getRepository(User::class)->findOneBy(['email' => $email]);
        if ($existingUser) {
            return new JsonResponse(['message' => 'User already exists'], Response::HTTP_CONFLICT
            );
        }
        $user = new User();
        $user->setEmail($email);
        $user->setRoles(['ROLE_USER']);
        // Hash the password before saving
        $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
        $user->setPassword($hashedPassword);
        $user->setTokenJwt('');
        $user->setLastConnection(new \DateTime());
        $em->persist($user);
        $em->flush();

        // send email to user

        // $emailMessage = (new Email())
        //     ->from('no-reply@yourdomain.com')
        //     ->to($user->getEmail())
        //     ->subject('Welcome to Salon!')
        //     ->text('Thank you for registering!');
        // $mailer->send($emailMessage);

        return new JsonResponse(['message' => 'Nouvel utilisateur créé avec succés'], Response::HTTP_CREATED);
       

    }
}
 
