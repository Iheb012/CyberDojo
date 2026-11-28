<?php

namespace App\Controller;

use App\Entity\Cours;
use App\Entity\Module;
use App\Entity\User;
use App\Repository\CertificatRepository;
use App\Repository\CoursRepository;
use App\Service\CertificatService;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class CoursController extends AbstractController
{
    private const MODULES_VALIDES = 'cours_modules_valides_';

    public function __construct(
        private readonly CoursRepository $cours,
        private readonly CertificatRepository $certificats,
        private readonly CertificatService $certificatService,
        private readonly RequestStack $requestStack,
    ) {
    }

    #[Route('/cours', name: 'app_cours_index')]
    #[IsGranted('ROLE_USER')]
    public function index(): Response
    {
        /** @var User|null $user */
        $user = $this->getUser();
        $certificats = $user !== null ? $this->certificats->findForUser($user) : [];

        // « Mes cours » est un relevé : seuls les cours réellement terminés et
        // certifiés pour l'agent connecté apparaissent, avec leurs modules.
        $certificatsParCours = [];
        foreach ($certificats as $certificat) {
            $coursCertifie = $certificat->getCours();
            $id = $coursCertifie?->getId();
            if ($id !== null) {
                $certificatsParCours[$id] = $certificat;
            }
        }

        $certifies = [];
        foreach ($this->cours->findPublies() as $coursItem) {
            $id = $coursItem->getId();
            if ($id === null || !isset($certificatsParCours[$id])) {
                continue;
            }
            $certifies[] = [
                'cours' => $coursItem,
                'modules' => $coursItem->getModulesOrdonnes(),
                'certificat' => $certificatsParCours[$id],
            ];
        }

        return $this->render('cours/index.html.twig', [
            'cours' => $certifies,
            'user' => $user,
            'certificats' => $certificats,
        ]);
    }

    #[Route('/cours/{slug}', name: 'app_cours_show')]
    #[IsGranted('ROLE_USER')]
    public function show(#[MapEntity(mapping: ['slug' => 'slug'])] Cours $cours, Request $request): Response
    {
        /** @var User|null $user */
        $user = $this->getUser();
        $certificat = $user !== null ? $this->certificats->findForCours($user, $cours) : null;
        $modulesValides = $user !== null ? $this->modulesValides($request, $cours) : [];

        return $this->render('cours/show.html.twig', [
            'cours' => $cours,
            'modules' => $cours->getModulesOrdonnes(),
            'certificat' => $certificat,
            'modulesValides' => $modulesValides,
            'tousModulesValides' => $certificat !== null || $this->tousModulesValides($cours, $modulesValides),
        ]);
    }

    #[Route('/cours/{slug}/modules/{module}/valider', name: 'app_cours_module_valider', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function validerModule(
        #[MapEntity(mapping: ['slug' => 'slug'])] Cours $cours,
        #[MapEntity(mapping: ['module' => 'id'])] Module $module,
        Request $request,
    ): Response {
        if (!$this->isCsrfTokenValid('module-'.$module->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Action invalide. Veuillez réessayer.');
        }

        if ($module->getCours()?->getId() !== $cours->getId()) {
            throw $this->createNotFoundException('Ce module n\'appartient pas à ce cours.');
        }

        /** @var User $user */
        $user = $this->getUser();
        $valides = $this->modulesValides($request, $cours);
        $moduleId = $module->getId();
        if ($moduleId !== null && !in_array($moduleId, $valides, true)) {
            $valides[] = $moduleId;
            $this->requestStack->getSession()->set(self::MODULES_VALIDES.$cours->getId(), $valides);
        }

        $this->addFlash('success', sprintf('Module « %s » validé.', $module->getTitre()));

        return $this->redirectToRoute('app_cours_show', ['slug' => $cours->getSlug()]);
    }

    #[Route('/cours/{slug}/terminer', name: 'app_cours_terminer', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function terminer(#[MapEntity(mapping: ['slug' => 'slug'])] Cours $cours, Request $request): Response
    {
        if (!$this->isCsrfTokenValid('cours-'.$cours->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Action invalide. Veuillez réessayer.');
        }

        /** @var User $user */
        $user = $this->getUser();
        $valides = $this->modulesValides($request, $cours);

        if (!$this->tousModulesValides($cours, $valides)) {
            $this->addFlash('error', 'Validez tous les modules du cours avant de demander votre certificat.');

            return $this->redirectToRoute('app_cours_show', ['slug' => $cours->getSlug()]);
        }

        try {
            $certificat = $this->certificatService->delivrerPourCours($user, $cours, $valides);
        } catch (\LogicException $exception) {
            $this->addFlash('error', $exception->getMessage());

            return $this->redirectToRoute('app_cours_show', ['slug' => $cours->getSlug()]);
        }

        $this->requestStack->getSession()->remove(self::MODULES_VALIDES.$cours->getId());
        $this->addFlash('success', sprintf('Certificat %s délivré : tous les cours ne sont plus qu\'une formalité.', $certificat->getCode()));

        return $this->redirectToRoute('app_certificat_show', ['code' => $certificat->getCode()]);
    }

    /** @return list<int> */
    private function modulesValides(Request $request, Cours $cours): array
    {
        $session = $this->requestStack->getSession();
        $valides = $session->get(self::MODULES_VALIDES.$cours->getId(), []);
        if (!is_array($valides)) {
            return [];
        }

        return array_values(array_unique(array_map('intval', array_filter($valides, static fn ($id): bool => is_int($id)))));
    }

    /** @param list<int> $valides */
    private function tousModulesValides(Cours $cours, array $valides): bool
    {
        $attendus = array_map(static fn (Module $module): ?int => $module->getId(), $cours->getModulesOrdonnes());
        $attendus = array_values(array_filter($attendus, static fn ($id): bool => $id !== null));
        sort($attendus);
        sort($valides);

        return $attendus !== [] && $attendus === $valides;
    }
}
