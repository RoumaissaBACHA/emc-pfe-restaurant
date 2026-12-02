<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\Fournisseur;
use App\Entity\Ingredient;
use App\Entity\ProduitFournisseur;
use App\Enum\Unite;
use Doctrine\ORM\EntityRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class ProduitFournisseurType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('ingredient', EntityType::class, [
                'class' => Ingredient::class,
                'choice_label' => 'nom',
                'label' => 'Ingrédient',
                'query_builder' => static fn (EntityRepository $r) => $r->createQueryBuilder('i')->orderBy('i.nom'),
            ])
            ->add('fournisseur', EntityType::class, [
                'class' => Fournisseur::class,
                'choice_label' => 'nom',
                'label' => 'Fournisseur',
                'query_builder' => static fn (EntityRepository $r) => $r->createQueryBuilder('f')->orderBy('f.nom'),
            ])
            ->add('designation', TextType::class, ['label' => 'Désignation commerciale', 'empty_data' => ''])
            ->add('codeBarres', TextType::class, ['label' => 'Code-barres EAN (optionnel)', 'required' => false])
            ->add('conditionnementQuantite', NumberType::class, ['label' => 'Quantité par conditionnement', 'scale' => 3, 'html5' => true, 'empty_data' => '0'])
            ->add('conditionnementUnite', EnumType::class, [
                'class' => Unite::class,
                'label' => 'Unité du conditionnement',
                'choice_label' => static fn (Unite $u): string => $u->label(),
            ])
            ->add('prixAchat', NumberType::class, ['label' => 'Prix d’achat HT du conditionnement (MAD)', 'scale' => 2, 'html5' => true, 'empty_data' => '0']);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => ProduitFournisseur::class]);
    }
}
