<?php

namespace App\Form;

use App\Entity\Cursus;
use App\Entity\Theme;
use App\Repository\ThemeRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class CursusType extends AbstractType
{
    // Build the cursus creation and editing form.
    public function buildForm(
        FormBuilderInterface $builder,
        array $options
    ): void
    {
        $builder

            // Select an existing theme.
            ->add('theme', EntityType::class, [
                'class' => Theme::class,
                'choice_label' => 'name',
                'label' => 'Thème',
                'placeholder' => 'Sélectionnez un thème',
                'required' => true,
                'query_builder' => function (
                    ThemeRepository $themeRepository
                ) {
                    return $themeRepository
                        ->createQueryBuilder('t')
                        ->orderBy('t.name', 'ASC');
                },
                'constraints' => [
                    new Assert\NotNull(
                        message: 'Veuillez sélectionner un thème.'
                    ),
                ],
            ])

            // Enter the cursus title.
            ->add('title', TextType::class, [
                'label' => 'Nom du cursus',
                'required' => true,
                'attr' => [
                    'maxlength' => 255,
                    'placeholder' => 'Saisissez le nom du cursus',
                ],
                'constraints' => [
                    new Assert\NotBlank(
                        message: 'Veuillez saisir le nom du cursus.'
                    ),
                    new Assert\Length(
                        max: 255,
                        maxMessage: 'Le nom du cursus ne doit pas dépasser 255 caractères.'
                    ),
                ],
            ])

            // Enter the cursus description and learning objectives.
            ->add('description', TextareaType::class, [
                'label' => 'Description du cursus',
                'required' => true,
                'attr' => [
                    'rows' => 5,
                    'placeholder' => 'Présentez le cursus et ses objectifs.',
                ],
                'constraints' => [
                    new Assert\NotBlank(
                        message: 'Veuillez saisir la description du cursus.'
                    ),
                ],
            ])

            // Enter the cursus price.
            ->add('price', NumberType::class, [
                'label' => 'Prix (€)',
                'required' => true,
                'input' => 'string',
                'scale' => 2,
                'html5' => true,
                'attr' => [
                    'min' => '0.01',
                    'max' => '99999999.99',
                    'step' => '0.01',
                    'placeholder' => '0,00',
                ],
                'constraints' => [
                    new Assert\NotBlank(
                        message: 'Veuillez saisir le prix du cursus.'
                    ),
                    new Assert\Positive(
                        message: 'Le prix doit être supérieur à zéro.'
                    ),
                    new Assert\LessThanOrEqual(
                        value: 99999999.99,
                        message: 'Le prix dépasse la valeur maximale autorisée.'
                    ),
                ],
            ]);
    }

    // Associate the form with the Cursus entity.
    public function configureOptions(
        OptionsResolver $resolver
    ): void
    {
        $resolver->setDefaults([
            'data_class' => Cursus::class,
        ]);
    }
}