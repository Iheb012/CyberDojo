<?php

namespace App\Controller;

use App\Entity\Ctf;
use App\Entity\Equipe;
use App\Entity\InvitationEquipe;
use App\Entity\ParticipationCtf;
use App\Entity\User;
use App\Enum\StatutInvitation;
use App\Enum\StatutParticipation;
use App\Form\CtfType;
use App\Form\EquipeType;
use App\Form\InvitationType;
use App\Repository\CertificatRepository;
use App\Repository\ChallengeRepository;
use App\Repository\CtfRepository;
use App\Repository\InvitationEquipeRepository;
use App\Repository\ParticipationCtfRepository;
use App\Security\Voter\CtfVoter;
use App\Service\CtfAccessManager;
use App\Service\CtfCompletionService;
use App\Service\CtfEligibility;
use App\Service\CtfMailer;
use App\Service\InvitationDelivery;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\String\Slugger\SluggerInterface;

final class CtfController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly CtfRepository $ctfs,
        private readonly ChallengeRepository $challenges,
        private readonly ParticipationCtfRepository $participations,
        private readonly InvitationEquipeRepository $invitations,
        private readonly CertificatRepository $certificats,
        private readonly CtfEligibility $eligibility,
        private readonly CtfAccessManager $access,
        private readonly CtfMailer $mailer,
        private readonly CtfCompletionService $completion,
        private readonly SluggerInterface $slugger,
        private readonly InvitationDelivery $delivery,
        private readonly CsrfTokenManagerInterface $csrf,
    ) {
    }

    #[Route('/ctf', name: 'app_ctf_index')]
    public function index(): Response
    {
        $user = $this->getUser();
        $estCertifie = $user instanceof User && ($user->estAdmin() || $this->eligibility->peutCreer($user));
        $raisons = $user instanceof User && !$user->estAdmin() ? $this->eligibility->raisonsManquantes($user) : [];

        $items = [];
        foreach ($this->ctfs->findActives() as $ctf) {
            $items[] = [
                'ctf' => $ctf,
                'visible' => $this->isGranted(CtfVoter::VIEW, $ctf),
                'participation' => $this->access->getParticipation($ctf),
            ];
        }

        return $this->render('ctf/index.html.twig', [
            'items' => $items,
            'estCertifie' => $estCertifie,
            'raisons' => $raisons,
        ]);
    }

    #[Route('/ctf/nouveau', name: 'app_ctf_new')]
    #[IsGranted('ROLE_USER')]
    public function new(Request $request): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $raisons = $this->eligibility->raisonsManquantes($user);
        if ($raisons !== []) {
            throw $this->createAccessDeniedException(
                'Construction verrouillée : '.implode(' ', $raisons)
            );
        }

        $ctf = new Ctf();
        $form = $this->createForm(CtfType::class, $ctf);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $slug = $this->slugger->slug((string) $form->get('titre')->getData())->lower()->toString();
            if ($this->ctfs->findOneBy(['slug' => $slug]) !== null) {
                $slug .= '-'.substr(bin2hex(random_bytes(3)), 0, 5);
            }

            $ctf->setSlug($slug)
                ->setCreatedBy($user)
                ->setActif(true);

            foreach ($form->get('challenges')->getData() as $challenge) {
                $ctf->addChallenge($challenge);
            }
            if ($ctf->getDateDebut() !== null) {
                $ctf->setDateDebut(\DateTimeImmutable::createFromInterface($ctf->getDateDebut()));
            }
            if ($ctf->getDateFin() !== null) {
                $ctf->setDateFin(\DateTimeImmutable::createFromInterface($ctf->getDateFin()));
            }

            $this->em->persist($ctf);
            $this->em->flush();
            $this->addFlash('success', 'Mission CTF créée. Vous pouvez maintenant lancer les opérations.');

            return $this->redirectToRoute('app_ctf_show', ['slug' => $ctf->getSlug()]);
        }

        return $this->render('ctf/new.html.twig', [
            'form' => $form->createView(),
            'icones' => Ctf::ICONES,
        ]);
    }

    #[Route('/ctf/{slug}', name: 'app_ctf_show')]
    public function show(#[MapEntity(mapping: ['slug' => 'slug'])] Ctf $ctf, Request $request): Response
    {
        $this->denyAccessUnlessGranted(CtfVoter::VIEW, $ctf);

        $participation = $this->access->getParticipation($ctf);
        $defis = $this->challenges->findByCtf($ctf);
        $resolus = [];
        foreach ($defis as $defi) {
            $resolus[$defi->getId()] = $participation !== null && $this->completion->estResolu($participation, $defi);
        }

        $user = $this->access->getCurrentUser();
        $equipe = $participation?->getEquipe();
        $estCapitaine = $user !== null && $equipe !== null && $equipe->getCreateur() === $user;

        $inviteForm = $estCapitaine ? $this->createForm(InvitationType::class)->createView() : null;
        $equipeForm = $user !== null && $ctf->estEquipe() && $equipe === null
            ? $this->createForm(EquipeType::class)->createView()
            : null;

        $invitationTokens = [];
        if ($estCapitaine && $equipe !== null) {
            foreach ($equipe->getInvitations() as $invitation) {
                $invitationId = $invitation->getId();
                if ($invitationId !== null) {
                    $invitationTokens[$invitationId] = [
                        'renvoyer' => $this->generateCsrf('ctf-invitation-renvoyer-'.$invitationId),
                        'revoquer' => $this->generateCsrf('ctf-invitation-revoquer-'.$invitationId),
                    ];
                }
            }
        }

        $certificat = null;
        if ($participation !== null && $participation->getStatut() === StatutParticipation::Terminee) {
            $certificat = $equipe !== null
                ? $this->certificats->findForCtfEquipe($equipe, $ctf)
                : ($user !== null
                    ? $this->certificats->findForCtfSolo($user, $ctf)
                    : null);
        }

        return $this->render('ctf/show.html.twig', [
            'ctf' => $ctf,
            'challenges' => $defis,
            'resolus' => $resolus,
            'participation' => $participation,
            'equipe' => $equipe,
            'estCapitaine' => $estCapitaine,
            'invitations' => $estCapitaine && $equipe !== null ? $equipe->getInvitations() : [],
            'inviteForm' => $inviteForm,
            'equipeForm' => $equipeForm,
            'certificat' => $certificat,
            'csrfJoin' => $this->generateCsrf('ctf-join-'.$ctf->getId()),
            'csrfFlag' => $this->generateCsrf('ctf-flag-'.$ctf->getId()),
            'csrfInvite' => $this->generateCsrf('ctf-invite-'.$ctf->getId()),
            'csrfTeam' => $this->generateCsrf('ctf-team-'.$ctf->getId()),
            'csrfInvitation' => $invitationTokens,
            'errors' => $request->query->all('errors'),
        ]);
    }

    #[Route('/ctf/{slug}/rejoindre', name: 'app_ctf_join', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function rejoindre(#[MapEntity(mapping: ['slug' => 'slug'])] Ctf $ctf, Request $request): Response
    {
        $this->denyAccessUnlessGranted(CtfVoter::VIEW, $ctf);
        if (!$this->isCsrfTokenValid('ctf-join-'.$ctf->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }
        if (!$ctf->estSolo()) {
            $this->addFlash('warning', 'Cette mission se joue en équipe : créez une équipe pour participer.');

            return $this->redirectToRoute('app_ctf_show', ['slug' => $ctf->getSlug()]);
        }

        /** @var User $user */
        $user = $this->getUser();
        if ($this->participations->findForUser($user, $ctf) === null) {
            $participation = (new ParticipationCtf())->setUser($user);
            $ctf->addParticipation($participation);
            $this->em->persist($participation);
            $this->em->flush();
            $this->addFlash('success', 'Inscription confirmée. Bonne chance, agent !');
        }

        return $this->redirectToRoute('app_ctf_show', ['slug' => $ctf->getSlug()]);
    }

    #[Route('/ctf/{slug}/equipe/nouvelle', name: 'app_ctf_team_new', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function nouvelleEquipe(#[MapEntity(mapping: ['slug' => 'slug'])] Ctf $ctf, Request $request): Response
    {
        $this->denyAccessUnlessGranted(CtfVoter::VIEW, $ctf);
        if (!$this->isCsrfTokenValid('ctf-team-'.$ctf->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }
        if (!$ctf->estEquipe()) {
            throw $this->createAccessDeniedException('Cette mission est en mode solo.');
        }

        /** @var User $user */
        $user = $this->getUser();
        foreach ($user->getEquipes() as $equipeExistante) {
            if ($equipeExistante->getCtf() === $ctf) {
                $this->addFlash('warning', 'Vous êtes déjà inscrit dans une équipe sur cette mission.');

                return $this->redirectToRoute('app_ctf_show', ['slug' => $ctf->getSlug()]);
            }
        }

        $equipe = new Equipe();
        $form = $this->createForm(EquipeType::class, $equipe);
        $form->handleRequest($request);
        if (!$form->isSubmitted() || !$form->isValid()) {
            $this->addFlash('warning', 'Nom d’équipe invalide.');

            return $this->redirectToRoute('app_ctf_show', ['slug' => $ctf->getSlug()]);
        }

        $equipe->setCreateur($user)->setCtf($ctf)->addMembre($user);
        $participation = (new ParticipationCtf())->setEquipe($equipe);
        $ctf->addParticipation($participation);
        $this->em->persist($equipe);
        $this->em->persist($participation);
        $this->em->flush();
        $this->addFlash('success', 'Équipe créée. Invitez au moins un deuxième agent (minimum 2 personnes).');

        return $this->redirectToRoute('app_ctf_show', ['slug' => $ctf->getSlug()]);
    }

    #[Route('/ctf/{slug}/equipe/inviter', name: 'app_ctf_invite', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function inviter(#[MapEntity(mapping: ['slug' => 'slug'])] Ctf $ctf, Request $request): Response
    {
        $this->denyAccessUnlessGranted(CtfVoter::VIEW, $ctf);
        if (!$this->isCsrfTokenValid('ctf-invite-'.$ctf->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $equipe = $this->capitaineEquipe($ctf);
        if (!$equipe->peutAccueillir()) {
            $this->addFlash('warning', 'L’équipe est complète.');

            return $this->redirectToRoute('app_ctf_show', ['slug' => $ctf->getSlug()]);
        }

        $form = $this->createForm(InvitationType::class);
        $form->handleRequest($request);
        if (!$form->isSubmitted() || !$form->isValid()) {
            $this->addFlash('warning', 'Adresse e-mail invalide.');

            return $this->redirectToRoute('app_ctf_show', ['slug' => $ctf->getSlug()]);
        }

        $email = mb_strtolower(trim((string) $form->get('email')->getData()));
        $maintenant = new \DateTimeImmutable();
        $invitation = null;
        foreach ($equipe->getInvitations() as $candidate) {
            if ($candidate->getEmail() !== $email) {
                continue;
            }
            if ($candidate->getStatut() === StatutInvitation::Acceptee) {
                $this->addFlash('warning', 'Cette adresse a déjà accepté une invitation dans cette équipe.');

                return $this->redirectToRoute('app_ctf_show', ['slug' => $ctf->getSlug()]);
            }
            if ($candidate->getStatut() !== StatutInvitation::EnAttente) {
                continue;
            }
            if ($candidate->getExpireLe() <= $maintenant) {
                $candidate->expire();
                continue;
            }
            if ($candidate->getStatutEnvoi() !== 'echec') {
                $this->addFlash('warning', 'Une invitation est déjà en attente pour cette adresse.');

                return $this->redirectToRoute('app_ctf_show', ['slug' => $ctf->getSlug()]);
            }
            // Une invitation en échec peut être relancée sans créer de doublon.
            $invitation = $candidate;
        }

        if ($invitation === null) {
            /** @var User $user */
            $user = $this->getUser();
            $invitation = (new InvitationEquipe())
                ->setEmail($email)
                ->setToken(bin2hex(random_bytes(32)))
                ->setEquipe($equipe)
                ->setCtf($ctf)
                ->setInvitedBy($user)
                ->setExpireLe(new \DateTimeImmutable('+7 days'));
            $this->em->persist($invitation);
        }

        if ($this->envoyerInvitation($invitation)) {
            $this->addFlash('success', sprintf(
                'Invitation envoyée à %s pour la CTF « %s » uniquement.',
                $email,
                $ctf->getTitre(),
            ));
        } else {
            $this->addFlash('error', sprintf(
                'L’envoi à %s a échoué. Vérifiez la configuration EmailJS, puis utilisez le bouton « Renvoyer » dans la liste des invitations.',
                $email,
            ));
        }

        return $this->redirectToRoute('app_ctf_show', ['slug' => $ctf->getSlug()]);
    }

    #[Route('/ctf/{slug}/equipe/invitation/{id<\d+>}/renvoyer', name: 'app_ctf_resend', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function renvoyer(#[MapEntity(mapping: ['slug' => 'slug'])] Ctf $ctf, int $id, Request $request): Response
    {
        $this->denyAccessUnlessGranted(CtfVoter::VIEW, $ctf);
        $equipe = $this->capitaineEquipe($ctf);
        $invitation = $this->invitationPourCapitaine($id, $ctf, $equipe);

        if (!$this->isCsrfTokenValid('ctf-invitation-renvoyer-'.$id, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }
        if ($invitation->getStatut() !== StatutInvitation::EnAttente
            || $invitation->getExpireLe() <= new \DateTimeImmutable()
        ) {
            $this->addFlash('warning', 'Cette invitation ne peut plus être renvoyée.');

            return $this->redirectToRoute('app_ctf_show', ['slug' => $ctf->getSlug()]);
        }

        if ($this->envoyerInvitation($invitation)) {
            $this->addFlash('success', sprintf('Invitation renvoyée à %s.', $invitation->getEmail()));
        } else {
            $this->addFlash('error', sprintf(
                'Nouvel échec de l’envoi à %s. Vérifiez EmailJS avant une nouvelle tentative.',
                $invitation->getEmail(),
            ));
        }

        return $this->redirectToRoute('app_ctf_show', ['slug' => $ctf->getSlug()]);
    }

    #[Route('/ctf/{slug}/equipe/invitation/{id<\d+>}/revoquer', name: 'app_ctf_revoke', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function revoquer(#[MapEntity(mapping: ['slug' => 'slug'])] Ctf $ctf, int $id, Request $request): Response
    {
        $this->denyAccessUnlessGranted(CtfVoter::VIEW, $ctf);
        $equipe = $this->capitaineEquipe($ctf);
        $invitation = $this->invitationPourCapitaine($id, $ctf, $equipe);

        if (!$this->isCsrfTokenValid('ctf-invitation-revoquer-'.$id, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $invitation->annuler();
        $this->em->flush();
        $this->addFlash('success', sprintf('Invitation de %s révoquée.', $invitation->getEmail()));

        return $this->redirectToRoute('app_ctf_show', ['slug' => $ctf->getSlug()]);
    }

    private function capitaineEquipe(Ctf $ctf): Equipe
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException('Connectez-vous pour gérer votre équipe.');
        }
        foreach ($user->getEquipes() as $equipeCandidate) {
            if ($equipeCandidate->getCtf() === $ctf && $equipeCandidate->getCreateur() === $user) {
                return $equipeCandidate;
            }
        }

        throw $this->createAccessDeniedException('Seul le capitaine peut gérer les invitations.');
    }

    private function invitationPourCapitaine(int $id, Ctf $ctf, Equipe $equipe): InvitationEquipe
    {
        $invitation = $this->invitations->find($id);
        if (!$invitation instanceof InvitationEquipe
            || $invitation->getCtf() !== $ctf
            || $invitation->getEquipe() !== $equipe
        ) {
            throw $this->createNotFoundException('Invitation introuvable dans cette équipe.');
        }

        return $invitation;
    }

    /** Tente l'envoi EmailJS et trace systématiquement le résultat en base. */
    private function envoyerInvitation(InvitationEquipe $invitation): bool
    {
        return $this->delivery->envoyer($invitation);
    }

    private function generateCsrf(string $id): string
    {
        return $this->csrf->getToken($id)->getValue();
    }
}
