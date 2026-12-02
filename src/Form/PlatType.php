<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\Plat;
use App\Enum\CategoriePlat;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class PlatType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nom', TextType::class, ['label' => 'Nom', 'empty_data' => ''])
            ->add('categorie', EnumType::class, [
                'class' => CategoriePlat::class,
                'label' => 'Catégorie',
                'choice_label' => static fn (CategoriePlat $c): string => $c->label(),
            ])
            ->add('description', TextareaType::class, ['label' => 'Description', 'required' => false])
            ->add('prixVente', NumberType::class, ['label' => 'Prix de vente TTC (MAD)', 'scale' => 2, 'html5' => true, 'empty_data' => '0'])
            ->add('actif', CheckboxType::class, ['label' => 'À la carte', 'required' => false]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Plat::class]);
    }
}
