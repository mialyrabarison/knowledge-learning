<?php

namespace App\Form;

use App\Entity\Theme;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class ThemeType extends AbstractType
{
    // Build the theme creation and editing form.
    public function buildForm(
        FormBuilderInterface $builder,
        array $options
    ): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Nom du thème',
                'required' => true,
                'attr' => [
                    'maxlength' => 150,
                    'placeholder' => 'Saisissez le nom du thème',
                ],
                'constraints' => [
                    new Assert\NotBlank(
                        message: 'Veuillez saisir le nom du thème.'
                    ),
                    new Assert\Length(
                        max: 150,
                        maxMessage: 'Le nom du thème ne doit pas dépasser 150 caractères.'
                    ),
                ],
            ]);
    }

    // Associate the form with the Theme entity.
    public function configureOptions(
        OptionsResolver $resolver
    ): void
    {
        $resolver->setDefaults([
            'data_class' => Theme::class,
        ]);
    }
}