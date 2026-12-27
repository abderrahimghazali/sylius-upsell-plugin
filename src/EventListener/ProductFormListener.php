<?php

declare(strict_types=1);

namespace Abderrahim\SyliusUpsellPlugin\EventListener;

use Abderrahim\SyliusUpsellPlugin\Entity\UpsellRelation;
use Abderrahim\SyliusUpsellPlugin\Repository\UpsellRelationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Sylius\Bundle\ResourceBundle\Event\ResourceControllerEvent;
use Sylius\Component\Core\Model\ProductInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RequestStack;

#[AsEventListener(event: 'sylius.product.pre_update', method: 'onProductPreUpdate')]
#[AsEventListener(event: 'sylius.product.pre_create', method: 'onProductPreUpdate')]
final class ProductFormListener
{
    public const REQUEST_ATTRIBUTE = '_upsell_relations';

    public const MAX_RELATIONS = 100;

    public function __construct(
        private readonly UpsellRelationRepository $upsellRelationRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly RequestStack $requestStack,
    ) {}

    public function onProductPreUpdate(ResourceControllerEvent $event): void
    {
        /** @var ProductInterface $product */
        $product = $event->getSubject();
        $request = $this->requestStack->getCurrentRequest();

        // Only sync when the product form carrying the relations field was submitted
        if (null === $request || !$request->attributes->has(self::REQUEST_ATTRIBUTE)) {
            return;
        }

        /** @var iterable<UpsellRelation> $submitted */
        $submitted = $request->attributes->get(self::REQUEST_ATTRIBUTE);

        $kept = [];
        $seenProducts = [];
        foreach ($submitted as $relation) {
            $relatedProduct = $relation->getRelatedProduct();
            if (null === $relatedProduct || $relatedProduct === $product || \in_array($relatedProduct, $seenProducts, true)) {
                continue;
            }

            $seenProducts[] = $relatedProduct;
            $relation->setSourceProduct($product);
            $relation->setPosition(\count($kept));
            $this->entityManager->persist($relation);
            $kept[] = $relation;
        }

        if (null === $product->getId()) {
            return;
        }

        foreach ($this->upsellRelationRepository->findBySourceProduct($product, self::MAX_RELATIONS) as $existing) {
            if (!\in_array($existing, $kept, true)) {
                $this->entityManager->remove($existing);
            }
        }
    }
}
