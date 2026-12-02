<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\Ingredient;
use App\Enum\Unite;
use Doctrine\ORM\EntityRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\FormBuilderInterface;

/** Ligne ingrédient + quantité + unité (PlatIngredient ou PreparationIngredient passé en data). */
final class LigneRecetteType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('ingredient', EntityType::class, [
                'class' => Ingredient::class,
                'choice_label' => 'nom',
                'label' => 'Ingrédient',
                'placeholder' => 'Choisir…',
                'query_builder' => static fn (EntityRepository $r) => $r->createQueryBuilder('i')->orderBy('i.nom'),
            ])
            ->add('quantite', NumberType::class, ['label' => 'Quantité', 'scale' => 3, 'html5' => true, 'empty_data' => '0'])
            ->add('unite', EnumType::class, [
                'class' => Unite::class,
                'label' => 'Unité',
                'choice_label' => static fn (Unite $u): string => $u->label(),
            ]);
    }
}
