<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\Ingredient;
use App\Enum\UniteBase;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\EnumType;

final class IngredientType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nom', TextType::class, ['label' => 'Nom', 'empty_data' => ''])
            ->add('uniteBase', EnumType::class, [
                'class' => UniteBase::class,
                'label' => 'Unité de base du stock',
                'choice_label' => static fn (UniteBase $u): string => $u->label(),
            ])
            ->add('seuilAlerte', NumberType::class, ['label' => 'Seuil d’alerte (unité de base)', 'scale' => 3, 'html5' => true, 'empty_data' => '0'])
            ->add('stockCible', NumberType::class, ['label' => 'Stock cible de réapprovisionnement', 'scale' => 3, 'html5' => true, 'empty_data' => '0']);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Ingredient::class]);
    }
}
