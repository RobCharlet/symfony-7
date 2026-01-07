<?php

namespace App\Form;

use App\DTO\ContactFormDTO;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use function Symfony\Component\Translation\t;

class ContactType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'empty_data' => '',
                'label' => t('contact_form.name'),
            ])
            ->add('email', TextType::class, [
                'empty_data' => '',
                'label' => t('contact_form.email'),
            ])
            ->add('message', TextareaType::class, [
                'empty_data' => '',
                'label' => t('contact_form.message'),
            ])
            ->add('service', ChoiceType::class, [
                'label' => t('contact_form.service'),
                'choices' => [
                    'Comptabilité' => 'compta@test.com',
                    'Assurance' => 'assurance@test.com',
                    'Sécurité' => 'securite@test.com',
                ],
            ])
            ->add('submit', SubmitType::class, [
                'label' => t('contact_form.submit'),
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => ContactFormDTO::class,
        ]);
    }
}
