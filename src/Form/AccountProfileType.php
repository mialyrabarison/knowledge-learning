<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

final class AccountProfileType extends AbstractType
{
    public function buildForm(
        FormBuilderInterface $builder,
        array $options
    ): void
    {
        // Allow the customer to edit their full name.
        $builder->add('fullName', TextType::class, [
            'label' => 'Nom complet',
            'required' => true,
            'trim' => true,

            'attr' => [
                'maxlength' => 255,
                'autocomplete' => 'name',
            ],

            'constraints' => [
                new Assert\NotBlank(
                    message: 'Veuillez renseigner votre nom complet.'
                ),

                new Assert\Length(
                    max: 255,
                    maxMessage: 'Votre nom complet ne doit pas dépasser {{ limit }} caractères.'
                ),
            ],
        ]);
    }

    public function configureOptions(
        OptionsResolver $resolver
    ): void
    {
        $resolver->setDefaults([
            'data_class' => null,

            // Enable CSRF protection for profile editing.
            'csrf_protection' => true,
            'csrf_token_id' => 'account_profile',
        ]);
    }
}