<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\Preparation;
use App\Enum\Unite;
use Doctrine\ORM\EntityRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\FormBuilderInterface;

/** Ligne préparation de base + quantité + unité (PlatPreparation passé en data). */
final class LignePreparationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('preparation', EntityType::class, [
                'class' => Preparation::class,
                'choice_label' => 'nom',
                'label' => 'Préparation de base',
                'placeholder' => 'Choisir…',
                'query_builder' => static fn (EntityRepository $r) => $r->createQueryBuilder('p')->orderBy('p.nom'),
            ])
            ->add('quantite', NumberType::class, ['label' => 'Quantité utilisée', 'scale' => 3, 'html5' => true, 'empty_data' => '0'])
            ->add('unite', EnumType::class, [
                'class' => Unite::class,
                'label' => 'Unité',
                'choice_label' => static fn (Unite $u): string => $u->label(),
            ]);
    }
}
