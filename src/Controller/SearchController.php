<?php

namespace App\Controller;

use App\Service\ElasticsearchService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class SearchController extends AbstractController
{
    #[Route('/product/search', name: 'search_product')]
    public function search(
        Request $request,
        ElasticsearchService $esService
    ): Response
    {
        $query = $request->query->get('q','');

        $results = [];

        if ($query){
            $searchParams = [
                'query' => [
                    'multi_match' => [
                        'query' => $query,
                        'fields' => ['name^2','description'],
                    ]
                ]
            ];
            $results = $esService->search('products', $searchParams)['hits']['hits'] ?? [];
        }

        return $this->render('search/index.html.twig', [
            'query' => $query,
            'results' => $results,
        ]);
    }
}
