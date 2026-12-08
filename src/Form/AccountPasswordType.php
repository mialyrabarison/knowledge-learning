<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Security\Core\Validator\Constraints\UserPassword;
use Symfony\Component\Validator\Constraints as Assert;

final class AccountPasswordType extends AbstractType
{
    public function buildForm(
        FormBuilderInterface $builder,
        array $options
    ): void
    {
        // Verify the customer's current password.
        $builder->add('currentPassword', PasswordType::class, [
            'label' => 'Mot de passe actuel',
            'required' => true,

            'attr' => [
                'autocomplete' => 'current-password',
            ],

            'constraints' => [
                new Assert\NotBlank(
                    message: 'Veuillez renseigner votre mot de passe actuel.'
                ),

                new UserPassword(
                    message: 'Votre mot de passe actuel est incorrect.'
                ),
            ],
        ]);

        // Request and confirm the new password.
        $builder->add('newPassword', RepeatedType::class, [
            'type' => PasswordType::class,
            'required' => true,

            'invalid_message' =>
                'Les deux nouveaux mots de passe doivent être identiques.',

            'options' => [
                'attr' => [
                    'autocomplete' => 'new-password',
                ],
            ],

            'first_options' => [
                'label' => 'Nouveau mot de passe',
            ],

            'second_options' => [
                'label' => 'Confirmer le nouveau mot de passe',
            ],

            'constraints' => [
                new Assert\NotBlank(
                    message: 'Veuillez renseigner un nouveau mot de passe.'
                ),

                new Assert\Length(
                    min: 8,
                    max: 72,
                    minMessage: 'Le mot de passe doit contenir au moins {{ limit }} caractères.',
                    maxMessage: 'Le mot de passe ne doit pas dépasser {{ limit }} caractères.'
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

            // Enable CSRF protection for password changes.
            'csrf_protection' => true,
            'csrf_token_id' => 'account_password',
        ]);
    }
}