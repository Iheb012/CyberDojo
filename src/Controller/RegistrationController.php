<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\RegistrationFormType;
use App\Repository\ParticipationCtfRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

final class RegistrationController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UserPasswordHasherInterface $hasher,
        private readonly ParticipationCtfRepository $participations,
    ) {
    }

    #[Route('/inscription', name: 'app_register')]
    public function register(Request $request): Response
    {
        if ($this->getUser() !== null) {
            return $this->redirectToRoute('app_dashboard');
        }

        $user = new User();
        $user->setEmail((string) $request->query->get('email', ''));
        $form = $this->createForm(RegistrationFormType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var string $plain */
            $plain = $form->get('plainPassword')->getData();
            $user->setPassword($this->hasher->hashPassword($user, $plain));
            $user->setIsVerified(true);
            $this->em->persist($user);

            // Un invité externe qui crée un compte récupère sa participation à la CTF concernée.
            foreach ($this->participations->findByEmailInvite($user->getEmail()) as $participation) {
                if ($participation->getUser() === null) {
                    $participation->setUser($user);
                }
            }

            $this->em->flush();
            $this->addFlash('success', 'Compte membre créé. Connectez-vous pour accéder au Dojo.');

            return $this->redirectToRoute('app_login');
        }

        return $this->render('security/register.html.twig', [
            'form' => $form->createView(),
        ]);
    }
}
