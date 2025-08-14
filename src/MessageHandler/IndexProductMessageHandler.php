<?php

namespace App\MessageHandler;

use App\Entity\Product;
use App\Message\IndexProductMessage;
use App\Service\ElasticsearchService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class IndexProductMessageHandler
{

    public function __construct(
        private EntityManagerInterface $em,
        private ElasticsearchService   $esService,
    )
    {
    }

    public function __invoke(IndexProductMessage $message): void
    {

        $product = $this->em->getRepository(Product::class)->find($message->productId);

        if (!$product) {
            return;
        }

        $this->esService->indexDocument('products', [
            'name' => $product->getName(),
            'description' => $product->getDescription(),
        ], (string)$product->getId());

    }
}
