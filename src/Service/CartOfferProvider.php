<?php

declare(strict_types=1);

namespace Abderrahim\SyliusUpsellPlugin\Service;

use Abderrahim\SyliusUpsellPlugin\Entity\UpsellOffer;
use Sylius\Component\Channel\Context\ChannelContextInterface;
use Sylius\Component\Core\Model\ChannelInterface;
use Sylius\Component\Core\Model\OrderInterface;
use Sylius\Component\Core\Model\ProductVariantInterface;
use Sylius\Component\Inventory\Checker\AvailabilityCheckerInterface;
use Sylius\Component\Order\Context\CartContextInterface;
use Sylius\Component\Order\Context\CartNotFoundException;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Resolves the upsell offer to show for the current cart, with the variant and prices it would be added at.
 */
final class CartOfferProvider
{
    public const DECLINED_SESSION_KEY = 'upsell_declined_offers';

    public function __construct(
        private readonly PostPurchaseOfferResolver $offerResolver,
        private readonly CartContextInterface $cartContext,
        private readonly ChannelContextInterface $channelContext,
        private readonly AvailabilityCheckerInterface $availabilityChecker,
        private readonly RequestStack $requestStack,
    ) {}

    /**
     * @return array{offer: UpsellOffer, variant: ProductVariantInterface, originalPrice: int, discountedPrice: int}|null
     */
    public function getOffer(): ?array
    {
        try {
            $cart = $this->cartContext->getCart();
        } catch (CartNotFoundException) {
            return null;
        }

        if (!$cart instanceof OrderInterface || $cart->getItems()->isEmpty()) {
            return null;
        }

        $request = $this->requestStack->getCurrentRequest();
        $declined = null !== $request && $request->hasSession()
            ? $request->getSession()->get(self::DECLINED_SESSION_KEY, [])
            : [];

        $offer = $this->offerResolver->resolve($cart, $declined);
        if (null === $offer) {
            return null;
        }

        /** @var ChannelInterface $channel */
        $channel = $this->channelContext->getChannel();

        $variant = $offer->getOfferVariant() ?? $offer->getOfferProduct()?->getEnabledVariants()->first();
        if (!$variant instanceof ProductVariantInterface) {
            return null;
        }

        $originalPrice = $variant->getChannelPricingForChannel($channel)?->getPrice();
        if (null === $originalPrice || !$this->availabilityChecker->isStockAvailable($variant)) {
            return null;
        }

        return [
            'offer' => $offer,
            'variant' => $variant,
            'originalPrice' => $originalPrice,
            'discountedPrice' => (int) round($originalPrice * (100 - $offer->getDiscountPercent()) / 100),
        ];
    }
}
