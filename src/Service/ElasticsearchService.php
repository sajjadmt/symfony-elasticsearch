<?php

namespace App\Service;

use Elastic\Elasticsearch\ClientBuilder;
use Elastic\Elasticsearch\Client;
use Elastic\Elasticsearch\Exception\ClientResponseException;
use Elastic\Elasticsearch\Exception\ServerResponseException;

class ElasticsearchService
{
    private Client $client;

    public function __construct()
    {
        $this->client = ClientBuilder::create()
            ->setHosts([($_ENV['ELASTICSEARCH_URL'] ?? 'http://elasticsearch:9200')])
            ->build();
    }

    /**
     * Check if Elasticsearch is available
     */
    public function ping(): bool
    {
        try {
            $response = $this->client->ping();
            return $response->getStatusCode() === 200;
        } catch (ClientResponseException|ServerResponseException $e) {
            return false;
        }
    }

    /**
     * Create an index
     */
    public function createIndex(string $indexName, array $mapping = []): array
    {
        $params = [
            'index' => $indexName,
        ];

        if (!empty($mapping)) {
            $params['body'] = [
                'mappings' => $mapping
            ];
        }

        try {
            return $this->client->indices()->create($params)->asArray();
        } catch (ClientResponseException|ServerResponseException $e) {
            throw new \RuntimeException('Failed to create index: ' . $e->getMessage());
        }
    }

    /**
     * Index a document
     */
    public function indexDocument(string $indexName, array $document, ?string $id = null): array
    {
        $params = [
            'index' => $indexName,
            'body' => $document,
        ];

        if ($id !== null) {
            $params['id'] = $id;
        }

        try {
            return $this->client->index($params)->asArray();
        } catch (ClientResponseException|ServerResponseException $e) {
            throw new \RuntimeException('Failed to index document: ' . $e->getMessage());
        }
    }

    /**
     * Search documents
     */
    public function search(string $indexName, array $query): array
    {
        $params = [
            'index' => $indexName,
            'body' => $query,
        ];

        try {
            return $this->client->search($params)->asArray();
        } catch (ClientResponseException|ServerResponseException $e) {
            throw new \RuntimeException('Failed to search: ' . $e->getMessage());
        }
    }

    /**
     * Get a document by ID
     */
    public function getDocument(string $indexName, string $id): array
    {
        $params = [
            'index' => $indexName,
            'id' => $id,
        ];

        try {
            return $this->client->get($params)->asArray();
        } catch (ClientResponseException|ServerResponseException $e) {
            throw new \RuntimeException('Failed to get document: ' . $e->getMessage());
        }
    }

    /**
     * Delete a document
     */
    public function deleteDocument(string $indexName, string $id): array
    {
        $params = [
            'index' => $indexName,
            'id' => $id,
        ];

        try {
            return $this->client->delete($params)->asArray();
        } catch (ClientResponseException|ServerResponseException $e) {
            throw new \RuntimeException('Failed to delete document: ' . $e->getMessage());
        }
    }

    /**
     * Get the Elasticsearch client for advanced operations
     */
    public function getClient(): Client
    {
        return $this->client;
    }
}
