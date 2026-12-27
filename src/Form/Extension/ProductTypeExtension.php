<?php

declare(strict_types=1);

namespace Abderrahim\SyliusUpsellPlugin\Form\Extension;

use Abderrahim\SyliusUpsellPlugin\EventListener\ProductFormListener;
use Abderrahim\SyliusUpsellPlugin\Form\Type\UpsellRelationType;
use Abderrahim\SyliusUpsellPlugin\Repository\UpsellRelationRepository;
use Sylius\Bundle\AdminBundle\Form\Type\ProductType;
use Sylius\Component\Core\Model\ProductInterface;
use Symfony\Component\Form\AbstractTypeExtension;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\UX\LiveComponent\Form\Type\LiveCollectionType;

final class ProductTypeExtension extends AbstractTypeExtension
{
    public function __construct(
        private readonly UpsellRelationRepository $upsellRelationRepository,
        private readonly RequestStack $requestStack,
    ) {}

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $product = $options['data'] ?? null;

        $builder->add('upsellRelations', LiveCollectionType::class, [
            'entry_type' => UpsellRelationType::class,
            'mapped' => false,
            'allow_add' => true,
            'allow_delete' => true,
            'label' => false,
            'data' => $product instanceof ProductInterface && null !== $product->getId()
                ? $this->upsellRelationRepository->findBySourceProduct($product, ProductFormListener::MAX_RELATIONS)
                : [],
        ]);

        // The field is unmapped: hand the submitted rows to ProductFormListener, which saves them
        // once the resource controller has validated the form.
        $builder->addEventListener(FormEvents::POST_SUBMIT, function (FormEvent $event): void {
            $this->requestStack->getCurrentRequest()?->attributes->set(
                ProductFormListener::REQUEST_ATTRIBUTE,
                $event->getForm()->get('upsellRelations')->getData() ?? [],
            );
        });
    }

    public static function getExtendedTypes(): iterable
    {
        return [ProductType::class];
    }
}
