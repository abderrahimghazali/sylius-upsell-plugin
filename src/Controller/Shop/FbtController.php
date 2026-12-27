<?php

declare(strict_types=1);

namespace Abderrahim\SyliusUpsellPlugin\Controller\Shop;

use Abderrahim\SyliusUpsellPlugin\Service\FrequentlyBoughtTogetherResolver;
use Abderrahim\SyliusUpsellPlugin\Service\UpsellAnalyticsService;
use Doctrine\ORM\EntityManagerInterface;
use Sylius\Component\Channel\Context\ChannelContextInterface;
use Sylius\Component\Core\Calculator\ProductVariantPricesCalculatorInterface;
use Sylius\Component\Core\Model\ChannelInterface;
use Sylius\Component\Core\Model\OrderInterface;
use Sylius\Component\Core\Model\OrderItemInterface;
use Sylius\Component\Core\Model\ProductInterface;
use Sylius\Component\Core\Model\ProductVariantInterface;
use Sylius\Component\Core\Repository\ProductRepositoryInterface;
use Sylius\Component\Inventory\Checker\AvailabilityCheckerInterface;
use Sylius\Component\Order\Context\CartContextInterface;
use Sylius\Component\Order\Modifier\OrderItemQuantityModifierInterface;
use Sylius\Component\Order\Modifier\OrderModifierInterface;
use Sylius\Component\Product\Resolver\ProductVariantResolverInterface;
use Sylius\Component\Resource\Factory\FactoryInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class FbtController extends AbstractController
{
    /** @param ProductRepositoryInterface<ProductInterface> $productRepository */
    public function __construct(
        private readonly FrequentlyBoughtTogetherResolver $resolver,
        private readonly ProductRepositoryInterface $productRepository,
        private readonly ProductVariantResolverInterface $variantResolver,
        private readonly ProductVariantPricesCalculatorInterface $pricesCalculator,
        private readonly AvailabilityCheckerInterface $availabilityChecker,
        private readonly ChannelContextInterface $channelContext,
        private readonly CartContextInterface $cartContext,
        private readonly OrderModifierInterface $orderModifier,
        private readonly OrderItemQuantityModifierInterface $orderItemQuantityModifier,
        private readonly FactoryInterface $orderItemFactory,
        private readonly UpsellAnalyticsService $analyticsService,
        private readonly EntityManagerInterface $entityManager,
    ) {}

    public function addAction(Request $request): JsonResponse
    {
        $token = $request->headers->get('X-CSRF-Token', '');
        if (!$this->isCsrfTokenValid('upsell_fbt', $token)) {
            return new JsonResponse(['error' => 'Invalid CSRF token'], Response::HTTP_FORBIDDEN);
        }

        $data = json_decode($request->getContent(), true);
        $productCode = \is_array($data) ? ($data['productCode'] ?? null) : null;
        $variantCodes = \is_array($data) ? ($data['variantCodes'] ?? null) : null;

        if (!\is_string($productCode) || !\is_array($variantCodes)) {
            return new JsonResponse(['error' => 'Invalid data'], Response::HTTP_BAD_REQUEST);
        }

        /** @var ChannelInterface $channel */
        $channel = $this->channelContext->getChannel();

        $product = $this->productRepository->findOneByChannelAndCode($channel, $productCode);
        if (null === $product) {
            return new JsonResponse(['error' => 'Product not found'], Response::HTTP_NOT_FOUND);
        }

        // Only variants currently suggested for this product can be added through this endpoint
        $suggested = [];
        foreach ($this->resolver->resolve($product) as $suggestedProduct) {
            $variant = $this->variantResolver->getVariant($suggestedProduct);
            if ($variant instanceof ProductVariantInterface && null !== $variant->getCode()) {
                $suggested[$variant->getCode()] = $variant;
            }
        }

        /** @var OrderInterface $cart */
        $cart = $this->cartContext->getCart();

        $added = 0;
        $revenue = 0;
        foreach (array_unique(array_filter($variantCodes, 'is_string')) as $variantCode) {
            $variant = $suggested[$variantCode] ?? null;
            if (
                null === $variant ||
                null === $variant->getChannelPricingForChannel($channel)?->getPrice() ||
                !$this->availabilityChecker->isStockAvailable($variant)
            ) {
                continue;
            }

            /** @var OrderItemInterface $orderItem */
            $orderItem = $this->orderItemFactory->createNew();
            $orderItem->setVariant($variant);
            $this->orderItemQuantityModifier->modify($orderItem, 1);
            $this->orderModifier->addToOrder($cart, $orderItem);

            ++$added;
            $revenue += $this->pricesCalculator->calculate($variant, ['channel' => $channel]);
        }

        if (0 === $added) {
            return new JsonResponse(['error' => 'No item could be added'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $this->entityManager->persist($cart);

        $session = $request->getSession();
        $impressions = $session->get(ImpressionController::SESSION_KEY, []);
        if (isset($impressions[$productCode])) {
            $this->analyticsService->recordAccepted((int) $impressions[$productCode], $revenue);
            unset($impressions[$productCode]);
            $session->set(ImpressionController::SESSION_KEY, $impressions);
        }

        $this->entityManager->flush();

        return new JsonResponse(['added' => $added]);
    }
}
