<?php

declare(strict_types=1);

namespace Abderrahim\SyliusUpsellPlugin\DependencyInjection;

use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Extension\PrependExtensionInterface;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;

final class SyliusUpsellExtension extends Extension implements PrependExtensionInterface
{
    public function load(array $configs, ContainerBuilder $container): void
    {
        $loader = new YamlFileLoader($container, new FileLocator(__DIR__ . '/../../config'));
        $loader->load('services.yaml');
    }

    public function prepend(ContainerBuilder $container): void
    {
        $loader = new YamlFileLoader($container, new FileLocator(__DIR__ . '/../../config'));

        // Load resource configurations
        $loader->load('resources/upsell_offer.yaml');

        // Load grid configurations
        $loader->load('grids/admin/upsell_offer.yaml');

        $container->prependExtensionConfig('twig', [
            'paths' => [
                __DIR__ . '/../../templates' => 'SyliusUpsellPlugin',
            ],
        ]);

        $hooks = [
            // FBT on the product page, right below the add-to-cart form
            'sylius_shop.product.show.content.info.summary' => [
                'upsell_frequently_bought_together' => [
                    'template' => '@SyliusUpsellPlugin/Shop/frequently_bought_together.html.twig',
                    'priority' => 50,
                ],
            ],
            // Upsell offer on the cart page, between the items and the coupon field
            'sylius_shop.cart.index.content.form.sections.general#left' => [
                'upsell_offer' => [
                    'template' => '@SyliusUpsellPlugin/Shop/cart_offer.html.twig',
                    'priority' => 150,
                ],
            ],
        ];

        // FBT relations tab on the admin product form
        foreach (['create', 'update'] as $action) {
            $hooks[sprintf('sylius_admin.product.%s.content.form.side_navigation', $action)] = [
                'upsell' => [
                    'template' => '@SyliusUpsellPlugin/Admin/product/form/side_navigation/upsell.html.twig',
                    'priority' => 50,
                ],
            ];
            $hooks[sprintf('sylius_admin.product.%s.content.form.sections', $action)] = [
                'upsell' => [
                    'template' => '@SyliusUpsellPlugin/Admin/product/form/sections/upsell.html.twig',
                    'priority' => 50,
                ],
            ];
        }

        $container->prependExtensionConfig('sylius_twig_hooks', ['hooks' => $hooks]);
    }
}
