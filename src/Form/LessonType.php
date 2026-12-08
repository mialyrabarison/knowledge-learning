<?php

namespace App\Form;

use App\Entity\Cursus;
use App\Entity\Lesson;
use App\Entity\Theme;
use App\Repository\CursusRepository;
use App\Repository\ThemeRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\UrlType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class LessonType extends AbstractType
{
    // Build the lesson creation and editing form.
    public function buildForm(
        FormBuilderInterface $builder,
        array $options
    ): void
    {
        $builder

            // Select a theme without storing it directly in the lesson.
            ->add('theme', EntityType::class, [
                'class' => Theme::class,
                'choice_label' => 'name',
                'label' => 'Thème',
                'mapped' => false,
                'required' => true,
                'placeholder' => 'Sélectionnez un thème',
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

            // Select a cursus and identify its associated theme.
            ->add('cursus', EntityType::class, [
                'class' => Cursus::class,
                'choice_label' => 'title',
                'label' => 'Cursus',
                'required' => true,
                'placeholder' => 'Sélectionnez un cursus',
                'query_builder' => function (
                    CursusRepository $cursusRepository
                ) {
                    return $cursusRepository
                        ->createQueryBuilder('c')
                        ->orderBy('c.title', 'ASC');
                },
                'choice_attr' => function (Cursus $cursus): array {
                    return [
                        'data-theme-id' => $cursus->getTheme()->getId(),
                    ];
                },
                'constraints' => [
                    new Assert\NotNull(
                        message: 'Veuillez sélectionner un cursus.'
                    ),
                ],
            ])

            // Enter the lesson title.
            ->add('title', TextType::class, [
                'label' => 'Nom de la leçon',
                'required' => true,
                'attr' => [
                    'maxlength' => 255,
                    'placeholder' => 'Saisissez le nom de la leçon',
                ],
                'constraints' => [
                    new Assert\NotBlank(
                        message: 'Veuillez saisir le nom de la leçon.'
                    ),
                    new Assert\Length(
                        max: 255,
                        maxMessage: 'Le nom de la leçon ne doit pas dépasser 255 caractères.'
                    ),
                ],
            ])

            // Enter the written lesson content.
            ->add('content', TextareaType::class, [
                'label' => 'Contenu de la leçon',
                'required' => true,
                'attr' => [
                    'rows' => 8,
                    'placeholder' => 'Saisissez le contenu du cours',
                ],
                'constraints' => [
                    new Assert\NotBlank(
                        message: 'Veuillez saisir le contenu de la leçon.'
                    ),
                ],
            ])

            // Enter and validate the complete lesson video URL.
            ->add('videoUrl', UrlType::class, [
                'label' => 'URL de la vidéo',
                'required' => true,
                'default_protocol' => null,
                'attr' => [
                    'maxlength' => 2048,
                    'placeholder' => 'https://...',
                ],
                'constraints' => [
                    new Assert\NotBlank(
                        message: 'Veuillez saisir l’adresse de la vidéo.'
                    ),
                    new Assert\Url(
                        protocols: ['http', 'https'],
                        requireTld: true,
                        message: 'Veuillez saisir une adresse URL valide.',
                        tldMessage: 'Veuillez saisir une adresse URL complète et valide.'
                    ),
                    new Assert\Length(
                        max: 2048,
                        maxMessage: 'L’adresse URL ne doit pas dépasser 2048 caractères.'
                    ),
                ],
            ])

            // Enter the lesson price.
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
                        message: 'Veuillez saisir le prix de la leçon.'
                    ),
                    new Assert\Positive(
                        message: 'Le prix doit être supérieur à zéro.'
                    ),
                    new Assert\LessThanOrEqual(
                        value: 99999999.99,
                        message: 'Le prix dépasse la valeur maximale autorisée.'
                    ),
                ],
            ])

            // Define the lesson order within its cursus.
            ->add('position', IntegerType::class, [
                'label' => 'Position dans le cursus',
                'required' => true,
                'attr' => [
                    'min' => 1,
                    'max' => 2147483647,
                    'step' => 1,
                    'placeholder' => '1',
                ],
                'constraints' => [
                    new Assert\NotBlank(
                        message: 'Veuillez saisir la position de la leçon.'
                    ),
                    new Assert\Positive(
                        message: 'La position doit être supérieure ou égale à 1.'
                    ),
                    new Assert\LessThanOrEqual(
                        value: 2147483647,
                        message: 'La position dépasse la valeur maximale autorisée.'
                    ),
                ],
            ]);

        // Preselect the associated theme when editing a lesson.
        $builder->addEventListener(
            FormEvents::POST_SET_DATA,
            function (FormEvent $event): void {
                $lesson = $event->getData();

                if ($lesson instanceof Lesson && $lesson->getCursus() !== null) {
                    $event->getForm()
                        ->get('theme')
                        ->setData($lesson->getCursus()->getTheme());
                }
            }
        );

        // Ensure that the selected cursus belongs to the selected theme.
        $builder->addEventListener(
            FormEvents::POST_SUBMIT,
            function (FormEvent $event): void {
                $form = $event->getForm();

                $theme = $form->get('theme')->getData();
                $cursus = $form->get('cursus')->getData();

                if ($theme instanceof Theme && $cursus instanceof Cursus) {
                    if ($cursus->getTheme()->getId() !== $theme->getId()) {
                        $form->get('cursus')->addError(
                            new FormError(
                                'Le cursus sélectionné ne correspond pas au thème choisi.'
                            )
                        );
                    }
                }
            }
        );
    }

    // Associate the form with the Lesson entity.
    public function configureOptions(
        OptionsResolver $resolver
    ): void
    {
        $resolver->setDefaults([
            'data_class' => Lesson::class,
        ]);
    }
}