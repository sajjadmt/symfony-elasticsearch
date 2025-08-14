<?php

namespace App\Controller;

use App\Entity\Product;
use App\Form\ProductType;
use App\Message\IndexProductMessage;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;

final class ProductController extends AbstractController
{
    #[Route('/product/new', name: 'new_product')]
    public function new(
        Request                $request,
        EntityManagerInterface $entityManager,
        MessageBusInterface    $messageBus,
    ): Response
    {

        $product = new Product();

        $form = $this->createForm(ProductType::class, $product);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {

            $entityManager->persist($product);
            $entityManager->flush();

            $messageBus->dispatch(new IndexProductMessage($product->getId()));

            $this->addFlash('success', 'Product Successfully Added');

            return $this->redirectToRoute('new_product');
        }

        return $this->render('product/new.html.twig', [
            'form' => $form->createView(),
        ]);
    }
}
