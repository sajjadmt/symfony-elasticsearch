<?php

namespace App\Controller;

use App\Service\ElasticsearchService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

class ElasticsearchController extends AbstractController
{
    private ElasticsearchService $elasticsearchService;

    public function __construct(ElasticsearchService $elasticsearchService)
    {
        $this->elasticsearchService = $elasticsearchService;
    }

    #[Route('/elasticsearch/ping', name: 'elasticsearch_ping', methods: ['GET'])]
    public function ping(): JsonResponse
    {
        $isAvailable = $this->elasticsearchService->ping();
        
        return $this->json([
            'success' => $isAvailable,
            'message' => $isAvailable ? 'Elasticsearch is available' : 'Elasticsearch is not available',
            'timestamp' => time()
        ]);
    }

    #[Route('/elasticsearch/create-index', name: 'elasticsearch_create_index', methods: ['POST'])]
    public function createIndex(Request $request): JsonResponse
    {
        $indexName = $request->request->get('index', 'my_index');
        $mapping = $request->request->all('mapping') ?: [
            'properties' => [
                'title' => ['type' => 'text'],
                'content' => ['type' => 'text'],
                'tags' => ['type' => 'keyword'],
                'created_at' => ['type' => 'date']
            ]
        ];

        try {
            $result = $this->elasticsearchService->createIndex($indexName, $mapping);
            
            return $this->json([
                'success' => true,
                'message' => 'Index created successfully',
                'index' => $indexName,
                'result' => $result
            ]);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Failed to create index: ' . $e->getMessage()
            ], 500);
        }
    }

    #[Route('/elasticsearch/index-document', name: 'elasticsearch_index_document', methods: ['POST'])]
    public function indexDocument(Request $request): JsonResponse
    {
        $indexName = $request->request->get('index', 'my_index');
        $id = $request->request->get('id');
        $document = $request->request->all('document') ?: [
            'title' => 'Sample Document',
            'content' => 'This is a sample document for Elasticsearch',
            'tags' => ['elasticsearch', 'symfony', 'php'],
            'created_at' => date('c')
        ];

        try {
            $result = $this->elasticsearchService->indexDocument($indexName, $document, $id);
            
            return $this->json([
                'success' => true,
                'message' => 'Document indexed successfully',
                'index' => $indexName,
                'result' => $result
            ]);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Failed to index document: ' . $e->getMessage()
            ], 500);
        }
    }

    #[Route('/elasticsearch/search', name: 'elasticsearch_search', methods: ['POST'])]
    public function search(Request $request): JsonResponse
    {
        $indexName = $request->request->get('index', 'my_index');
        $searchTerm = $request->request->get('search', '');
        
        $query = [
            'query' => [
                'multi_match' => [
                    'query' => $searchTerm,
                    'fields' => ['title^2', 'content', 'tags']
                ]
            ]
        ];

        if (empty($searchTerm)) {
            $query = [
                'query' => [
                    'match_all' => (object) []
                ]
            ];
        }

        try {
            $result = $this->elasticsearchService->search($indexName, $query);
            
            return $this->json([
                'success' => true,
                'message' => 'Search completed successfully',
                'index' => $indexName,
                'search_term' => $searchTerm,
                'total_hits' => $result['hits']['total']['value'] ?? 0,
                'results' => $result['hits']['hits'] ?? []
            ]);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Search failed: ' . $e->getMessage()
            ], 500);
        }
    }

    #[Route('/elasticsearch/get-document/{index}/{id}', name: 'elasticsearch_get_document', methods: ['GET'])]
    public function getDocument(string $index, string $id): JsonResponse
    {
        try {
            $result = $this->elasticsearchService->getDocument($index, $id);
            
            return $this->json([
                'success' => true,
                'message' => 'Document retrieved successfully',
                'index' => $index,
                'id' => $id,
                'document' => $result
            ]);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Failed to get document: ' . $e->getMessage()
            ], 404);
        }
    }

    #[Route('/elasticsearch/delete-document/{index}/{id}', name: 'elasticsearch_delete_document', methods: ['DELETE'])]
    public function deleteDocument(string $index, string $id): JsonResponse
    {
        try {
            $result = $this->elasticsearchService->deleteDocument($index, $id);
            
            return $this->json([
                'success' => true,
                'message' => 'Document deleted successfully',
                'index' => $index,
                'id' => $id,
                'result' => $result
            ]);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Failed to delete document: ' . $e->getMessage()
            ], 500);
        }
    }

    #[Route('/elasticsearch/bulk-index', name: 'elasticsearch_bulk_index', methods: ['POST'])]
    public function bulkIndex(Request $request): JsonResponse
    {
        $indexName = $request->request->get('index', 'my_index');
        $count = (int) $request->request->get('count', 10);

        try {
            $client = $this->elasticsearchService->getClient();
            $params = ['body' => []];

            for ($i = 1; $i <= $count; $i++) {
                $params['body'][] = [
                    'index' => [
                        '_index' => $indexName,
                        '_id' => 'bulk_doc_' . $i
                    ]
                ];
                $params['body'][] = [
                    'title' => "Bulk Document $i",
                    'content' => "This is bulk document number $i created for testing purposes.",
                    'tags' => ['bulk', 'test', 'document'],
                    'created_at' => date('c'),
                    'doc_number' => $i
                ];
            }

            $result = $client->bulk($params);
            
            return $this->json([
                'success' => true,
                'message' => "$count documents indexed successfully",
                'index' => $indexName,
                'took' => $result['took'] ?? 0,
                'errors' => $result['errors'] ?? false
            ]);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Bulk indexing failed: ' . $e->getMessage()
            ], 500);
        }
    }
}
