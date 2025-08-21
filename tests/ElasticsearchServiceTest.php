<?php

namespace App\Tests;

use App\Service\ElasticsearchService;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class ElasticsearchServiceTest extends KernelTestCase
{
    private ElasticsearchService $es;

    public function setUp(): void
    {
        self::bootKernel();
        $this->es = static::getContainer()->get(ElasticsearchService::class);
    }

    public function testPing(): void
    {
        $this->assertIsBool($this->es->ping());
    }

    public function testCreateIndex(): void
    {
        $indexName = 'test_create_index_' . uniqid();

        $this->es->createIndex($indexName, [
            'properties' => [
                'name' => ['type' => 'text'],
                'description' => ['type' => 'text'],
                'tags' => ['type' => 'keyword'],
            ]
        ]);
        $indices = $this->es->getClient()->indices()->exists(['index' => $indexName])->asBool();
        $this->assertTrue($indices, "Index $indexName should exist after creation.");
    }

    public function testIndexDocument(): void
    {
        $id = 'test_' . uniqid();
        $index = 'test_index_document_' . $id;
        $doc = [
            'name' => 'Test Product_' . uniqid(),
            'description' => 'This is a test product for  test_' . uniqid(),
            'tags' => ['test_' . uniqid()],
        ];
        $result = $this->es->indexDocument($index, $doc, $id);
        $this->assertEquals($id, $result['_id'] ?? null, "Index $index id should match id $id");
    }

    public function testSearch(): void
    {
        $id = 'test_' . uniqid();
        $indexName = 'test_search_document_' . $id;
        $doc = [
            'id' => $id,
            'name' => 'Product_' . $id,
            'description' => 'This is a test product for test_' . uniqid(),
            'tags' => ['test_' . uniqid()],
        ];
        $this->es->indexDocument($indexName, $doc, $id);
        $this->es->getClient()->indices()->refresh(['index' => $indexName]);
        $query = [
            'query' => [
                'multi_match' => [
                    'query' => $id,
                    'fields' => ['id', 'name', 'description'],
                ],
            ],
        ];
        $search = $this->es->search($indexName, $query);
        $firstId = $search['hits']['hits'][0]['_id'] ?? null;
        $this->assertEquals($id, $firstId, 'First hit id should be our indexed id');
    }

}
