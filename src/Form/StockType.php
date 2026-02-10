<?php

namespace App\Form;

use App\Entity\Stock;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Bundle\SecurityBundle\Security;

class StockType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        $security = $options['security'] ?? null;

        if (!$security instanceof Security) {
            throw new \LogicException(
                'StockType requires the "security" option to be an instance of Symfony\Bundle\SecurityBundle\Security.'
            );
        }

        $user = $security->getUser();
        if (!$user) {
            throw new \LogicException('StockType cannot be used without an authenticated user!');
        }

        $builder
            ->add('place', TextType::class, ['label' => 'Emplacement'])
            ->add('qteMin')
            ->add('qteMax')
            ->add('approQte', IntegerType::class, ['label' => 'Qte en commande']);

        $builder->addEventListener(
            FormEvents::PRE_SET_DATA,
            function (FormEvent $event) use ($user) {
                $form = $event->getForm();
                $roles = $user->getRoles();

                if (in_array('ROLE_ADMIN', $roles) || in_array('ROLE_COORD', $roles) || in_array('ROLE_SUPER', $roles)) {
                    $form->add('qteStock', NumberType::class);
                } else {
                    $form->add('qteStock', NumberType::class, ['disabled' => true]);
                }
            }
        );
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults([
            'data_class' => Stock::class,
            // 🔹 On ajoute l'option security obligatoire
            'security' => null,
        ]);
    }
}
