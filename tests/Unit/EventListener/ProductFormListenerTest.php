<?php

declare(strict_types=1);

namespace Tests\Abderrahim\SyliusUpsellPlugin\Unit\EventListener;

use Abderrahim\SyliusUpsellPlugin\Entity\UpsellRelation;
use Abderrahim\SyliusUpsellPlugin\EventListener\ProductFormListener;
use Abderrahim\SyliusUpsellPlugin\Repository\UpsellRelationRepository;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Sylius\Bundle\ResourceBundle\Event\ResourceControllerEvent;
use Sylius\Component\Core\Model\ProductInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

final class ProductFormListenerTest extends TestCase
{
    private UpsellRelationRepository&MockObject $repository;
    private EntityManagerInterface&MockObject $entityManager;
    private RequestStack $requestStack;
    private ProductFormListener $listener;

    protected function setUp(): void
    {
        $this->repository = $this->createMock(UpsellRelationRepository::class);
        $this->entityManager = $this->createMock(EntityManagerInterface::class);
        $this->requestStack = new RequestStack();
        $this->listener = new ProductFormListener($this->repository, $this->entityManager, $this->requestStack);
    }

    public function testLeavesRelationsAloneWhenTheFieldWasNotSubmitted(): void
    {
        $this->requestStack->push(new Request());

        $this->repository->expects(self::never())->method('findBySourceProduct');
        $this->entityManager->expects(self::never())->method('remove');
        $this->entityManager->expects(self::never())->method('persist');

        $this->listener->onProductPreUpdate(new ResourceControllerEvent($this->createProduct(1)));
    }

    public function testSyncsSubmittedRelations(): void
    {
        $product = $this->createProduct(1);
        $related = $this->createProduct(2);

        $kept = new UpsellRelation();
        $kept->setRelatedProduct($related);
        $duplicate = new UpsellRelation();
        $duplicate->setRelatedProduct($related);
        $selfReference = new UpsellRelation();
        $selfReference->setRelatedProduct($product);
        $removed = new UpsellRelation();

        $request = new Request();
        $request->attributes->set(ProductFormListener::REQUEST_ATTRIBUTE, [$kept, $duplicate, $selfReference]);
        $this->requestStack->push($request);

        $this->repository->method('findBySourceProduct')->willReturn([$kept, $removed]);

        $this->entityManager->expects(self::once())->method('persist')->with($kept);
        $this->entityManager->expects(self::once())->method('remove')->with($removed);

        $this->listener->onProductPreUpdate(new ResourceControllerEvent($product));

        self::assertSame($product, $kept->getSourceProduct());
        self::assertSame(0, $kept->getPosition());
    }

    private function createProduct(int $id): ProductInterface&MockObject
    {
        $product = $this->createMock(ProductInterface::class);
        $product->method('getId')->willReturn($id);

        return $product;
    }
}
