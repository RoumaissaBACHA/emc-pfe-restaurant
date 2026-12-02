<?php

declare(strict_types=1);

namespace App\Form;

use App\Enum\Allergene;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\FormBuilderInterface;

/** Saisie manuelle des allergènes d’un produit (aucune case cochée = « aucun allergène », confirmé). */
final class AllergenesManuelsType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('allergenes', EnumType::class, [
            'class' => Allergene::class,
            'multiple' => true,
            'expanded' => true,
            'required' => false,
            'label' => 'Allergènes présents',
            'choice_label' => static fn (Allergene $a): string => $a->label(),
        ]);
    }
}
