<?php

namespace App\EventSubscriber;

use App\Entity\User;
use App\Event\ContactRequestEvent;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;

class ResponseSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly MailerInterface $mailer
    )
    {
    }

    public function onContactRequestEvent(ContactRequestEvent $event): void
    {
        $data = $event->data;

        $email = new TemplatedEmail()
            ->to($data->getService())
            ->from('noreply@votresite.com')
            ->replyTo($data->getEmail())
            ->subject(sprintf('Message from %s', $data->getName()))
            ->htmlTemplate('emails/contact.html.twig')
            ->context(['data' => $data]);
        $this->mailer->send($email);
    }

    public function onLoginSuccessEvent(LoginSuccessEvent $event): void
    {
        $user = $event->getUser();

        if (!$user instanceof User) {
            return;
        }

        $email = new Email()
            ->to($user->getEmail())
            ->from('noreply@votresite.com')
            ->subject('Message from Recipes site')
            ->text('Vous vous êtes connecté')
        ;
        $this->mailer->send($email);
    }

    public static function getSubscribedEvents(): array
    {
        return [
            ContactRequestEvent::class => 'onContactRequestEvent',
            LoginSuccessEvent::class => 'onLoginSuccessEvent',
        ];
    }
}
