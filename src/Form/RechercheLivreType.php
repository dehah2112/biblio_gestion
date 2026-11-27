<?php

namespace App\Form;

use App\Entity\Auteur;
use App\Entity\Categorie;
use App\Entity\Editeur;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class RechercheLivreType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('categorie', EntityType::class, [
                'class' => Categorie::class,
                'required' => false,
                'placeholder' => 'Toutes les catégories',
                'label' => 'Catégorie',
            ])
            ->add('auteur', EntityType::class, [
                'class' => Auteur::class,
                'required' => false,
                'placeholder' => 'Tous les auteurs',
                'label' => 'Auteur',
            ])
            ->add('editeur', EntityType::class, [
                'class' => Editeur::class,
                'required' => false,
                'placeholder' => 'Tous les éditeurs',
                'label' => 'Éditeur',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'method' => 'GET',          // critères dans l'URL : ?categorie=1&auteur=2
            'csrf_protection' => false, // inutile pour une simple recherche
        ]);
    }

    public function getBlockPrefix(): string
    {
        return ''; // URL propre : ?categorie=1 au lieu de ?recherche_livre[categorie]=1
    }
}