<?php

declare(strict_types=1);

namespace Abderrahim\SyliusUpsellPlugin\Controller\Shop;

use Abderrahim\SyliusUpsellPlugin\Entity\UpsellImpression;
use Abderrahim\SyliusUpsellPlugin\Service\CartOfferProvider;
use Abderrahim\SyliusUpsellPlugin\Service\UpsellAnalyticsService;
use Doctrine\ORM\EntityManagerInterface;
use Sylius\Component\Channel\Context\ChannelContextInterface;
use Sylius\Component\Core\Model\OrderInterface;
use Sylius\Component\Core\Model\OrderItemInterface;
use Sylius\Component\Order\Context\CartContextInterface;
use Sylius\Component\Order\Modifier\OrderItemQuantityModifierInterface;
use Sylius\Component\Order\Processor\OrderProcessorInterface;
use Sylius\Component\Resource\Factory\FactoryInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Endpoints behind the upsell offer card shown on the cart page.
 */
final class PostPurchaseController extends AbstractController
{
    private const IMPRESSIONS_SESSION_KEY = 'upsell_offer_impressions';

    public function __construct(
        private readonly CartOfferProvider $cartOfferProvider,
        private readonly ChannelContextInterface $channelContext,
        private readonly CartContextInterface $cartContext,
        private readonly OrderProcessorInterface $orderProcessor,
        private readonly OrderItemQuantityModifierInterface $orderItemQuantityModifier,
        private readonly FactoryInterface $orderItemFactory,
        private readonly EntityManagerInterface $entityManager,
        private readonly UpsellAnalyticsService $analyticsService,
    ) {}

    public function shownAction(int $offerId, Request $request): Response
    {
        if (!$this->hasValidToken($request)) {
            return new JsonResponse(['error' => 'Invalid CSRF token'], Response::HTTP_FORBIDDEN);
        }

        $cartOffer = $this->cartOfferProvider->getOffer();
        $session = $request->getSession();
        $impressions = $session->get(self::IMPRESSIONS_SESSION_KEY, []);

        // One impression per offer per session
        if (null === $cartOffer || $cartOffer['offer']->getId() !== $offerId || isset($impressions[$offerId])) {
            return new Response(null, Response::HTTP_NO_CONTENT);
        }

        $impression = $this->analyticsService->recordImpression(
            UpsellImpression::TYPE_POST_PURCHASE,
            null,
            $cartOffer['offer']->getOfferProduct()?->getCode() ?? '',
            $this->channelContext->getChannel()->getCode() ?? '',
            $cartOffer['offer'],
        );
        $this->entityManager->flush();

        $impressions[$offerId] = $impression->getId();
        $session->set(self::IMPRESSIONS_SESSION_KEY, $impressions);

        return new Response(null, Response::HTTP_NO_CONTENT);
    }

    public function acceptAction(int $offerId, Request $request): JsonResponse
    {
        if (!$this->hasValidToken($request)) {
            return new JsonResponse(['error' => 'Invalid CSRF token'], Response::HTTP_FORBIDDEN);
        }

        // The cart must qualify for this offer right now
        $cartOffer = $this->cartOfferProvider->getOffer();
        if (null === $cartOffer || $cartOffer['offer']->getId() !== $offerId) {
            return new JsonResponse(['error' => 'Offer not available'], Response::HTTP_GONE);
        }

        /** @var OrderInterface $cart */
        $cart = $this->cartContext->getCart();

        /** @var OrderItemInterface $orderItem */
        $orderItem = $this->orderItemFactory->createNew();
        $orderItem->setVariant($cartOffer['variant']);

        if ($cartOffer['offer']->getDiscountPercent() > 0) {
            $orderItem->setUnitPrice($cartOffer['discountedPrice']);
            $orderItem->setImmutable(true);
        }

        $this->orderItemQuantityModifier->modify($orderItem, 1);

        // Added as its own line: OrderModifier::addToOrder() would merge it into a line of the same variant
        $cart->addItem($orderItem);
        $this->orderProcessor->process($cart);

        $impressionId = $this->forgetImpression($request, $offerId);
        if (null !== $impressionId) {
            $this->analyticsService->recordAccepted($impressionId, $cartOffer['discountedPrice']);
        }

        $this->entityManager->flush();

        return new JsonResponse(['success' => true, 'revenue' => $cartOffer['discountedPrice']]);
    }

    public function declineAction(int $offerId, Request $request): JsonResponse
    {
        if (!$this->hasValidToken($request)) {
            return new JsonResponse(['error' => 'Invalid CSRF token'], Response::HTTP_FORBIDDEN);
        }

        $session = $request->getSession();
        $declined = $session->get(CartOfferProvider::DECLINED_SESSION_KEY, []);
        if (!\in_array($offerId, $declined, true)) {
            $declined[] = $offerId;
            $session->set(CartOfferProvider::DECLINED_SESSION_KEY, \array_slice($declined, -50));
        }

        $impressionId = $this->forgetImpression($request, $offerId);
        if (null !== $impressionId) {
            $this->analyticsService->recordDeclined($impressionId);
            $this->entityManager->flush();
        }

        return new JsonResponse(['success' => true]);
    }

    private function hasValidToken(Request $request): bool
    {
        return $this->isCsrfTokenValid('upsell_offer', $request->headers->get('X-CSRF-Token', ''));
    }

    private function forgetImpression(Request $request, int $offerId): ?int
    {
        $session = $request->getSession();
        $impressions = $session->get(self::IMPRESSIONS_SESSION_KEY, []);
        $impressionId = $impressions[$offerId] ?? null;

        unset($impressions[$offerId]);
        $session->set(self::IMPRESSIONS_SESSION_KEY, $impressions);

        return null !== $impressionId ? (int) $impressionId : null;
    }
}
