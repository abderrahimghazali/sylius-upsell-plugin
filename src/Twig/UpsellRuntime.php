<?php

declare(strict_types=1);

namespace Abderrahim\SyliusUpsellPlugin\Twig;

use Abderrahim\SyliusUpsellPlugin\Entity\UpsellConfiguration;
use Abderrahim\SyliusUpsellPlugin\Entity\UpsellOffer;
use Abderrahim\SyliusUpsellPlugin\Service\CartOfferProvider;
use Abderrahim\SyliusUpsellPlugin\Service\FrequentlyBoughtTogetherResolver;
use Abderrahim\SyliusUpsellPlugin\Service\UpsellConfigurationProvider;
use Sylius\Component\Core\Model\ProductInterface;
use Sylius\Component\Core\Model\ProductVariantInterface;
use Twig\Extension\RuntimeExtensionInterface;

final class UpsellRuntime implements RuntimeExtensionInterface
{
    public function __construct(
        private readonly FrequentlyBoughtTogetherResolver $resolver,
        private readonly UpsellConfigurationProvider $configurationProvider,
        private readonly CartOfferProvider $cartOfferProvider,
    ) {}

    /**
     * @return array{offer: UpsellOffer, variant: ProductVariantInterface, originalPrice: int, discountedPrice: int}|null
     */
    public function getCartOffer(): ?array
    {
        return $this->cartOfferProvider->getOffer();
    }

    /**
     * @return ProductInterface[]
     */
    public function getFrequentlyBoughtTogether(ProductInterface $product): array
    {
        return $this->resolver->resolve($product);
    }

    public function getConfiguration(): UpsellConfiguration
    {
        return $this->configurationProvider->getConfiguration();
    }
}
