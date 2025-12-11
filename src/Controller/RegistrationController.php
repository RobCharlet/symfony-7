<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\RegistrationFormType;
use App\Repository\UserRepository;
use App\Security\EmailVerifier;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mime\Address;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;
use SymfonyCasts\Bundle\VerifyEmail\Exception\VerifyEmailExceptionInterface;

class RegistrationController extends AbstractController
{
    public function __construct(private EmailVerifier $emailVerifier)
    {
    }

    #[Route('/register', name: 'app_register')]
    public function register(Request $request, UserPasswordHasherInterface $userPasswordHasher, EntityManagerInterface $entityManager): Response
    {
        $user = new User();
        $form = $this->createForm(RegistrationFormType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var string $plainPassword */
            $plainPassword = $form->get('plainPassword')->getData();

            // encode the plain password
            $user->setPassword($userPasswordHasher->hashPassword($user, $plainPassword));

            $entityManager->persist($user);
            $entityManager->flush();

            // generate a signed url and email it to the user
            $this->emailVerifier->sendEmailConfirmation('app_verify_email', $user,
                (new TemplatedEmail())
                    ->from(new Address('contact@recipe.fr', 'Contact'))
                    ->to((string) $user->getEmail())
                    ->subject('Please Confirm your Email')
                    ->htmlTemplate('registration/confirmation_email.html.twig')
            );

            $this->addFlash('info', 'Your account has been created. Please check your email.');

            // do anything else you need here, like send an email

            return $this->redirectToRoute('home');
        }

        return $this->render('registration/register.html.twig', [
            'registrationForm' => $form,
        ]);
    }

    #[Route('/verify/email', name: 'app_verify_email')]
    public function verifyUserEmail(Request $request, TranslatorInterface $translator, UserRepository $userRepository): Response
    {
        // retrieve the user id from the url
        $id = $request->query->get('id');

        // Verify user id exists and is not null
        if (null === $id) {
            return $this->redirectToRoute('home');
        }

        $user = $userRepository->find($id);

        // Verify user is persisted in the database
        if (null === $user) {
            return $this->redirectToRoute('home');
        }

        // validate an email confirmation link, sets User::isVerified=true and persists
        try {
            $this->emailVerifier->handleEmailConfirmation($request, $user);
        } catch (VerifyEmailExceptionInterface $exception) {
            $this->addFlash('verify_email_error', $translator->trans($exception->getReason(), [], 'VerifyEmailBundle'));

            return $this->redirectToRoute('app_login');
        }

        // @TODO Change the redirect on success and handle or remove the flash message in your templates
        $this->addFlash('success', 'Your email address has been verified. You can now login.');

        return $this->redirectToRoute('app_login');
    }

    #[Route('/resend-verification', name: 'app_resend_verification', methods: ['GET'])]
    public function resendVerification(Request $request): Response
    {
        $email = $request->getSession()->get('_unverified_email');

        return $this->render('registration/resend_verification.html.twig', [
            'email' => $email,
        ]);
    }

    #[Route('/resend-verification', name: 'app_resend_verification_process', methods: ['POST'])]
    public function processResendVerification(Request $request, EntityManagerInterface $em, UserRepository $userRepository): Response
    {
        $email = $request->request->get('email');

        if (!$email) {
            $this->addFlash('error', 'Please enter your email address.');
            return $this->redirectToRoute('app_resend_verification');
        }

        // Find User by email
        $user = $userRepository->findOneBy(['email' => $email]);

        if (!$user) {
            // Need to stay blurry
            $this->addFlash('info', 'If an account exists with this email, a verification email has been sent.');
            return $this->redirectToRoute('app_login');
        }

        // If already verified
        if ($user->isVerified()) {
            $this->addFlash('info', 'Your email is already verified.');
            return $this->redirectToRoute('app_login');
        }

        // Check resend rate limit
        if (!$user->canResendVerification()) {
            $this->addFlash('error', 'Too many verification emails sent. Please wait before trying again.');
            return $this->redirectToRoute('app_resend_verification');
        }

        // Update ResendVerification count => reset count.

        // If last resends more than 3 hours
        if ($user->getLastVerificationEmailSentAt() === null
            || $user->getLastVerificationEmailSentAt() <= new \DateTime('-3 hour')
        ) {
            $user->resetVerificationEmailSentCount();
        }

        $user->incrementVerificationEmailSentCount();
        $user->setLastVerificationEmailSentAt(new \DateTimeImmutable());

        // Resend confirmation email
        $this->emailVerifier->sendEmailConfirmation('app_verify_email', $user,
            (new TemplatedEmail())
                ->from(new Address('contact@recipe.fr', 'Contact'))
                ->to((string) $user->getEmail())
                ->subject('Please Confirm your Email')
                ->htmlTemplate('registration/confirmation_email.html.twig')
        );

        // Update User
        $em->flush();

        $this->addFlash('success', 'A new verification email has been sent to your address. Please check your inbox.');

        // Clear session
        $request->getSession()->remove('_unverified_email');

        return $this->redirectToRoute('app_login');
    }
}
