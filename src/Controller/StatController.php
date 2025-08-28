<?php

namespace App\Controller;

use App\Entity\Statistic;   
use App\Entity\Turnover;
use App\Repository\StatisticRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\SalonsRepository;
use App\Repository\TurnoverRepository;
use Symfony\Component\Serializer\SerializerInterface;

final class StatController extends AbstractController
{
    #[Route('/statistic/average-turnover', name: 'app_stat_average_turnover', methods: ['GET'])]
    public function getAverageTurnover(
        Request $request,
        TurnoverRepository $turnoverRepository,
        StatisticRepository $statisticRepository,
        EntityManagerInterface $em,
        SerializerInterface $serializer
    ): JsonResponse {
        try {
            // Get current month and year if not provided
            $date = new \DateTime();
            $month = (int) $request->query->get('month', $date->format('m'));
            $year = (int) $request->query->get('year', $date->format('Y'));

            // Check if statistics already exist for this period
            $existingStats = $statisticRepository->findOneBy([
                'month' => $month,
                'year' => $year
            ]);

            if ($existingStats) {
                return new JsonResponse([
                    'status' => 'success',
                    'message' => 'Statistics already calculated for this period',
                    'data' => [
                        'national_average' => $existingStats->getNationalAverage(),
                        'regional_average' => $existingStats->getRegionalAverage(),
                        'departmental_average' => $existingStats->getDepartmentalAverage(),
                        'month' => $month,
                        'year' => $year
                    ]
                ]);
            }

            // Get turnovers for the specified period
            $turnovers = $turnoverRepository->getAverageTurnoverByPeriod($month, $year);
            
            if (empty($turnovers)) {
                return new JsonResponse([
                    'status' => 'error',
                    'message' => 'No turnover data found for the specified period'
                ], 404);
            }

            // Calculate averages
            $nationalTotal = 0;
            $nationalCount = 0;
            $regionalAverages = [];
            $departmentalAverages = [];

            foreach ($turnovers as $turnover) {
                $amount = $turnover['amount'];
                $regionId = $turnover['region_id'];
                $deptId = $turnover['department_id'];

                // National average
                $nationalTotal += $amount;
                $nationalCount++;

                // Regional average
                if (!isset($regionalAverages[$regionId])) {
                    $regionalAverages[$regionId] = ['total' => 0, 'count' => 0];
                }
                $regionalAverages[$regionId]['total'] += $amount;
                $regionalAverages[$regionId]['count']++;

                // Departmental average
                if (!isset($departmentalAverages[$deptId])) {
                    $departmentalAverages[$deptId] = ['total' => 0, 'count' => 0];
                }
                $departmentalAverages[$deptId]['total'] += $amount;
                $departmentalAverages[$deptId]['count']++;
            }

            // Calculate final averages
            $nationalAverage = $nationalCount > 0 ? $nationalTotal / $nationalCount : 0;
            
            $regionalAverage = 0;
            foreach ($regionalAverages as $data) {
                if ($data['count'] > 0) {
                    $regionalAverage += $data['total'] / $data['count'];
                }
            }
            $regionalAverage = count($regionalAverages) > 0 ? $regionalAverage / count($regionalAverages) : 0;

            $departmentalAverage = 0;
            foreach ($departmentalAverages as $data) {
                if ($data['count'] > 0) {
                    $departmentalAverage += $data['total'] / $data['count'];
                }
            }
            $departmentalAverage = count($departmentalAverages) > 0 ? $departmentalAverage / count($departmentalAverages) : 0;

            // Save statistics
            $statistic = new Statistic();
            $statistic->setMonth($month);
            $statistic->setYear($year);
            $statistic->setNationalAverage($nationalAverage);
            $statistic->setRegionalAverage($regionalAverage);
            $statistic->setDepartmentalAverage($departmentalAverage);
            $statistic->setCreatedAt(new \DateTime());

            $em->persist($statistic);
            $em->flush();

            return new JsonResponse([
                'status' => 'success',
                'message' => 'Statistics calculated and saved successfully',
                'data' => [
                    'national_average' => $nationalAverage,
                    'regional_average' => $regionalAverage,
                    'departmental_average' => $departmentalAverage,
                    'month' => $month,
                    'year' => $year
                ]
            ]);

        } catch (\Exception $e) {
            return new JsonResponse([
                'status' => 'error',
                'message' => 'An error occurred while processing statistics: ' . $e->getMessage()
            ], 500);
        }
    }
}