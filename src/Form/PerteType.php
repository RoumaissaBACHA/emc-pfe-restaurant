<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\Ingredient;
use App\Enum\MotifPerte;
use App\Enum\Unite;
use Doctrine\ORM\EntityRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints as Assert;

/** Formulaire de déclaration de perte (données sous forme de tableau). */
final class PerteType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('ingredient', EntityType::class, [
                'class' => Ingredient::class,
                'choice_label' => 'nom',
                'label' => 'Ingrédient',
                'placeholder' => 'Choisir…',
                'constraints' => [new Assert\NotNull(message: 'Choisissez un ingrédient.')],
                'query_builder' => static fn (EntityRepository $r) => $r->createQueryBuilder('i')->orderBy('i.nom'),
            ])
            ->add('quantite', NumberType::class, [
                'label' => 'Quantité perdue',
                'scale' => 3,
                'html5' => true,
                'empty_data' => '0',
                'constraints' => [new Assert\Positive(message: 'La quantité doit être strictement positive.')],
            ])
            ->add('unite', EnumType::class, [
                'class' => Unite::class,
                'label' => 'Unité',
                'choice_label' => static fn (Unite $u): string => $u->label(),
            ])
            ->add('motif', EnumType::class, [
                'class' => MotifPerte::class,
                'label' => 'Motif',
                'choice_label' => static fn (MotifPerte $m): string => $m->label(),
            ])
            ->add('commentaire', TextType::class, ['label' => 'Commentaire', 'required' => false]);
    }
}
