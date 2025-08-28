<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\SalonsRepository;
use App\Repository\TurnoverRepository;
use Symfony\Component\Serializer\SerializerInterface;

final class IndexController extends AbstractController
{
    #[Route('/index', name: 'app_index')]
    public function index(): Response
    {
        return $this->render('index/index.html.twig', [
            'controller_name' => 'IndexController',
        ]);
    }

    // Get all salons
    #[Route('/salons', name: 'app_salons')]
    public function getSalons(
        SalonsRepository $salonsRepository,
        SerializerInterface $serializer
    ): JsonResponse
    {
       $data = $salonsRepository->findAll();
       $jsonData = $serializer->serialize($data, 'json', ['groups' => 'salons:read']);
       return new JsonResponse($jsonData, 200, [], true);
    }

// history of turnover for a salon for the last turnover entries
    #[Route('/turnover/history/{salonId}', name: 'app_turnover_history
', methods: ['GET'])]
    public function getTurnoverHistory(
        int $salonId,
        TurnoverRepository $turnoverRepository,
        SerializerInterface $serializer
    ): JsonResponse {
        $data = $turnoverRepository->findBy(
            ['salon_id' => $salonId],
            ['date' => 'DESC'],
            10 // Limit to last 10 entries
        );

        if (empty($data)) {
            return new JsonResponse(['message' => 'No turnover data found for this salon'], Response::HTTP_NOT_FOUND);
        }

        $jsonData = $serializer->serialize($data, 'json', ['groups' => 'turnover:read']);
        return new JsonResponse($jsonData, 200, [], true);
    }   




    //new tutnover record
    #[Route('/turnover', name: 'app_new_turnover', methods: ['POST'])]
    public function newTurnover(Request $request, EntityManagerInterface $em): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $salonId = $data['salon_id'] ?? null;
        $amount = $data['amount'] ?? null;
        $date = $data['date'] ?? null;

        if (!$salonId || !$amount || !$date) {
            return new JsonResponse(['message' => 'Missing required fields'], Response::HTTP_BAD_REQUEST);
        }

        // Create and persist the new Turnover entity
        $turnover = new \App\Entity\Turnover();
        $turnover->setSalonId($salonId);
        $turnover->setAmount($amount);
        $turnover->setDate(new \DateTime($date));

        $em->persist($turnover);
        $em->flush();

        return new JsonResponse(['message' => 'New turnover record created successfully'], Response::HTTP_CREATED);
    }

}
