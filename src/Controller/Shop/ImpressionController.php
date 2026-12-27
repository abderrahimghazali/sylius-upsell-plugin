<?php

declare(strict_types=1);

namespace Abderrahim\SyliusUpsellPlugin\Controller\Shop;

use Abderrahim\SyliusUpsellPlugin\Entity\UpsellImpression;
use Abderrahim\SyliusUpsellPlugin\Service\UpsellAnalyticsService;
use Doctrine\ORM\EntityManagerInterface;
use Sylius\Component\Channel\Context\ChannelContextInterface;
use Sylius\Component\Core\Model\ChannelInterface;
use Sylius\Component\Core\Model\ProductInterface;
use Sylius\Component\Core\Repository\ProductRepositoryInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Records that the FBT section was shown. Acceptance is recorded server-side by FbtController,
 * and cart offer impressions by PostPurchaseController.
 */
final class ImpressionController extends AbstractController
{
    public const SESSION_KEY = 'upsell_fbt_impressions';

    private const MAX_IMPRESSIONS_PER_SESSION = 20;

    /** @param ProductRepositoryInterface<ProductInterface> $productRepository */
    public function __construct(
        private readonly UpsellAnalyticsService $analyticsService,
        private readonly ProductRepositoryInterface $productRepository,
        private readonly ChannelContextInterface $channelContext,
        private readonly EntityManagerInterface $entityManager,
    ) {}

    public function recordAction(Request $request): JsonResponse
    {
        // Validate CSRF token
        $token = $request->headers->get('X-CSRF-Token', '');
        if (!$this->isCsrfTokenValid('upsell_impression', $token)) {
            return new JsonResponse(['error' => 'Invalid CSRF token'], Response::HTTP_FORBIDDEN);
        }

        $data = json_decode($request->getContent(), true);

        if (!\is_array($data) || !\is_string($data['productCode'] ?? null) || '' === $data['productCode']) {
            return new JsonResponse(['error' => 'Invalid data'], Response::HTTP_BAD_REQUEST);
        }

        $productCode = $data['productCode'];

        // One impression per product per session
        $session = $request->getSession();
        $impressions = $session->get(self::SESSION_KEY, []);
        if (isset($impressions[$productCode])) {
            return new JsonResponse(['impressionId' => $impressions[$productCode]]);
        }

        if (\count($impressions) >= self::MAX_IMPRESSIONS_PER_SESSION) {
            return new JsonResponse(['error' => 'Rate limit exceeded'], Response::HTTP_TOO_MANY_REQUESTS);
        }

        /** @var ChannelInterface $channel */
        $channel = $this->channelContext->getChannel();

        if (null === $this->productRepository->findOneByChannelAndCode($channel, $productCode)) {
            return new JsonResponse(['error' => 'Invalid data'], Response::HTTP_BAD_REQUEST);
        }

        $impression = $this->analyticsService->recordImpression(
            UpsellImpression::TYPE_FBT,
            null,
            $productCode,
            $channel->getCode() ?? '',
        );

        $this->entityManager->flush();

        $impressions[$productCode] = $impression->getId();
        $session->set(self::SESSION_KEY, $impressions);

        return new JsonResponse(['impressionId' => $impression->getId()]);
    }
}
