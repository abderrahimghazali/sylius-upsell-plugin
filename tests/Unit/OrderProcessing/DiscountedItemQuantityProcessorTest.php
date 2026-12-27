<?php

declare(strict_types=1);

namespace Tests\Abderrahim\SyliusUpsellPlugin\Unit\OrderProcessing;

use Abderrahim\SyliusUpsellPlugin\OrderProcessing\DiscountedItemQuantityProcessor;
use PHPUnit\Framework\TestCase;
use Sylius\Component\Core\Model\Order;
use Sylius\Component\Core\Model\OrderItem;
use Sylius\Component\Core\Model\OrderItemUnit;
use Sylius\Component\Core\Model\ProductVariantInterface;
use Sylius\Component\Order\Factory\OrderItemUnitFactory;
use Sylius\Component\Order\Modifier\OrderItemQuantityModifier;
use Sylius\Component\Resource\Factory\Factory;

final class DiscountedItemQuantityProcessorTest extends TestCase
{
    private OrderItemQuantityModifier $quantityModifier;
    private DiscountedItemQuantityProcessor $processor;

    protected function setUp(): void
    {
        $this->quantityModifier = new OrderItemQuantityModifier(new OrderItemUnitFactory(OrderItemUnit::class));
        $this->processor = new DiscountedItemQuantityProcessor($this->quantityModifier, new Factory(OrderItem::class));
    }

    public function testMovesExtraUnitsOfADiscountedLineToARegularLine(): void
    {
        $variant = $this->createMock(ProductVariantInterface::class);

        $discounted = new OrderItem();
        $discounted->setVariant($variant);
        $discounted->setUnitPrice(800);
        $discounted->setImmutable(true);
        $this->quantityModifier->modify($discounted, 3);

        $order = new Order();
        $order->addItem($discounted);

        $this->processor->process($order);

        self::assertSame(1, $discounted->getQuantity());
        self::assertCount(2, $order->getItems());

        /** @var OrderItem $regular */
        $regular = $order->getItems()->last();
        self::assertFalse($regular->isImmutable());
        self::assertSame($variant, $regular->getVariant());
        self::assertSame(2, $regular->getQuantity());
    }

    public function testLeavesRegularLinesUntouched(): void
    {
        $item = new OrderItem();
        $item->setVariant($this->createMock(ProductVariantInterface::class));
        $this->quantityModifier->modify($item, 3);

        $order = new Order();
        $order->addItem($item);

        $this->processor->process($order);

        self::assertCount(1, $order->getItems());
        self::assertSame(3, $item->getQuantity());
    }
}
