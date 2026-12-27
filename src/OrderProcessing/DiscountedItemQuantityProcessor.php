<?php

declare(strict_types=1);

namespace Abderrahim\SyliusUpsellPlugin\OrderProcessing;

use Sylius\Component\Core\Model\OrderInterface;
use Sylius\Component\Core\Model\OrderItemInterface;
use Sylius\Component\Order\Model\OrderInterface as BaseOrderInterface;
use Sylius\Component\Order\Modifier\OrderItemQuantityModifierInterface;
use Sylius\Component\Order\Processor\OrderProcessorInterface;
use Sylius\Component\Resource\Factory\FactoryInterface;

/**
 * An accepted upsell offer is an immutable line at a discounted unit price, and Sylius merges any later
 * add-to-cart of the same variant into that line. Keep the discounted line at one unit and move the
 * rest to a regular line, which the prices recalculator (priority 50) then prices normally.
 */
final class DiscountedItemQuantityProcessor implements OrderProcessorInterface
{
    public function __construct(
        private readonly OrderItemQuantityModifierInterface $orderItemQuantityModifier,
        private readonly FactoryInterface $orderItemFactory,
    ) {}

    public function process(BaseOrderInterface $order): void
    {
        if (!$order instanceof OrderInterface || !$order->canBeProcessed()) {
            return;
        }

        /** @var OrderItemInterface $item */
        foreach ($order->getItems()->toArray() as $item) {
            if (!$item->isImmutable() || $item->getQuantity() <= 1) {
                continue;
            }

            $excess = $item->getQuantity() - 1;
            $this->orderItemQuantityModifier->modify($item, 1);

            $regularItem = $this->findRegularItem($order, $item);
            if (null === $regularItem) {
                /** @var OrderItemInterface $regularItem */
                $regularItem = $this->orderItemFactory->createNew();
                $regularItem->setVariant($item->getVariant());
                $order->addItem($regularItem);
            }

            $this->orderItemQuantityModifier->modify($regularItem, $regularItem->getQuantity() + $excess);
        }
    }

    private function findRegularItem(OrderInterface $order, OrderItemInterface $discountedItem): ?OrderItemInterface
    {
        /** @var OrderItemInterface $item */
        foreach ($order->getItems() as $item) {
            if (!$item->isImmutable() && $item->getVariant() === $discountedItem->getVariant()) {
                return $item;
            }
        }

        return null;
    }
}
