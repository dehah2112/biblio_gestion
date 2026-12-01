<?php

namespace App\Form;

use App\Entity\Auteur;
use App\Entity\Categorie;
use App\Entity\Editeur;
use App\Entity\Livre;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class LivreType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('titre', TextType::class, ['label' => 'Titre'])
            ->add('isbn', TextType::class, ['label' => 'ISBN'])
            ->add('nbPages', IntegerType::class, ['label' => 'Nombre de pages', 'attr' => ['min' => 1]])
            ->add('dateEdition', DateType::class, ['label' => "Date d'édition", 'widget' => 'single_text'])
            ->add('nbExemplaires', IntegerType::class, ['label' => "Nombre d'exemplaires", 'attr' => ['min' => 1]])
            ->add('prix', MoneyType::class, ['label' => 'Prix', 'currency' => 'TND', 'scale' => 2])
            ->add('editeur', EntityType::class, [
                'class' => Editeur::class,
                'label' => 'Éditeur',
                'placeholder' => '— Choisir un éditeur —',
            ])
            ->add('categorie', EntityType::class, [
                'class' => Categorie::class,
                'label' => 'Catégorie',
                'placeholder' => '— Choisir une catégorie —',
            ])
            ->add('auteurs', EntityType::class, [
                'class' => Auteur::class,
                'label' => 'Auteur(s)',
                'multiple' => true,
                'expanded' => true, // cases à cocher, plus pratiques qu'une liste Ctrl+clic
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Livre::class,
        ]);
    }
}