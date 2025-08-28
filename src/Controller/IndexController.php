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

    // Get all turnover records
    #[Route('/turnover', name: 'app_turnover')]
    public function getTurnover(
        TurnoverRepository $turnoverRepository,
        SerializerInterface $serializer
    ): JsonResponse
    {
       $data = $turnoverRepository->findAll();
       $jsonData = $serializer->serialize($data, 'json', ['groups' => 'turnover:read']);
       return new JsonResponse($jsonData, 200, [], true);
    }

    // get average turnover per salon in statistic when data is available in turnover table ans show in statistic table
    // #[Route('/turnover/average', name: 'app_turnover_average')]
    // public function getAverageTurnover(
    //     TurnoverRepository $turnoverRepository,
    //     SerializerInterface $serializer
    // ): JsonResponse
    // {
    //     $data = $turnoverRepository->getAverageTurnover();
    //     $jsonData = $serializer->serialize($data, 'json', ['groups' => 'turnover:read']);

    //     // Assuming $data is an array of turnover records, calculate the average
    //     $totalAmount = 0;
       
    //     if ($data) {
    //         $region_avg_turnover = 
    //     }
    // }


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
