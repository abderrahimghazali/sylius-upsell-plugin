<?php

declare(strict_types=1);

namespace Abderrahim\SyliusUpsellPlugin\Form\Type;

use Abderrahim\SyliusUpsellPlugin\Entity\UpsellRelation;
use Sylius\Bundle\AdminBundle\Form\Type\ProductAutocompleteType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class UpsellRelationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('relatedProduct', ProductAutocompleteType::class, [
            'label' => 'upsell.form.related_product',
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => UpsellRelation::class,
        ]);
    }

    public function getBlockPrefix(): string
    {
        return 'upsell_relation';
    }
}
