<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\Preparation;
use App\Enum\UniteBase;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class PreparationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nom', TextType::class, ['label' => 'Nom', 'empty_data' => ''])
            ->add('description', TextareaType::class, ['label' => 'Description', 'required' => false])
            ->add('rendementQuantite', NumberType::class, ['label' => 'Quantité produite par la recette', 'scale' => 3, 'html5' => true, 'empty_data' => '0'])
            ->add('rendementUnite', EnumType::class, [
                'class' => UniteBase::class,
                'label' => 'Unité du rendement',
                'choice_label' => static fn (UniteBase $u): string => $u->label(),
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Preparation::class]);
    }
}
