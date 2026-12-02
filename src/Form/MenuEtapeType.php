<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\MenuEtape;
use App\Entity\Plat;
use Doctrine\ORM\EntityRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class MenuEtapeType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nom', TextType::class, ['label' => 'Étape (ex. Entrée)', 'empty_data' => ''])
            ->add('ordre', IntegerType::class, ['label' => 'Ordre', 'empty_data' => '1'])
            ->add('plats', EntityType::class, [
                'class' => Plat::class,
                'choice_label' => 'nom',
                'multiple' => true,
                'by_reference' => false,
                'label' => 'Plats au choix (Ctrl/Cmd pour multi-sélection)',
                'query_builder' => static fn (EntityRepository $r) => $r->createQueryBuilder('p')->orderBy('p.categorie')->addOrderBy('p.nom'),
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => MenuEtape::class]);
    }
}
