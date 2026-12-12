<?php

namespace App\Controller;

use App\Entity\Lab;
use App\Entity\Module;
use App\Form\LabType;
use App\Repository\LabRepository;
use App\Service\FlagChecker;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Admin screens of the timed labs of course modules (everything under /admin: ROLE_ADMIN). */
#[IsGranted('ROLE_ADMIN')]
final class LabAdminController extends AbstractController
{
    #[Route('/admin/labs', name: 'app_admin_lab_index', methods: ['GET'])]
    public function index(LabRepository $labs): Response
    {
        return $this->render('lab_admin/index.html.twig', [
            'labs' => $labs->findBy([], ['module' => 'ASC', 'ordre' => 'ASC', 'id' => 'ASC']),
        ]);
    }

    #[Route('/admin/module/{id<\d+>}/lab/ajouter', name: 'app_admin_lab_new', methods: ['GET', 'POST'])]
    public function new(Module $module, Request $request, EntityManagerInterface $entityManager, FlagChecker $flags): Response
    {
        $lab = (new Lab())->setModule($module)->setOrdre($module->getLabs()->count() + 1);

        return $this->handle($lab, $request, $entityManager, $flags, 'Le lab a été ajouté au module.');
    }

    #[Route('/admin/labs/{id<\d+>}/modifier', name: 'app_admin_lab_edit', methods: ['GET', 'POST'])]
    public function edit(Lab $lab, Request $request, EntityManagerInterface $entityManager, FlagChecker $flags): Response
    {
        return $this->handle($lab, $request, $entityManager, $flags, 'Le lab a été mis à jour.');
    }

    #[Route('/admin/labs/{id<\d+>}/supprimer', name: 'app_admin_lab_delete', methods: ['POST'])]
    public function delete(Lab $lab, Request $request, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete_lab_'.$lab->getId(), (string) $request->request->get('_token'))) {
            $entityManager->remove($lab);
            $entityManager->flush();
            $this->addFlash('success', 'Le lab a été supprimé.');
        }

        return $this->redirectToRoute('app_admin_lab_index');
    }

    private function handle(Lab $lab, Request $request, EntityManagerInterface $entityManager, FlagChecker $flags, string $message): Response
    {
        $form = $this->createForm(LabType::class, $lab);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $flag = trim((string) $form->get('flag')->getData());
            if ($lab->isDocker()) {
                if ('' !== $flag) {
                    $lab->setFlagHash($flags->hash($flag));
                }
                $lab->setScenario(null);
            } else {
                // A simulated lab uses per-session flags: nothing else to keep.
                $lab->setFlagHash(null)->setFichierCompose(null);
            }

            $entityManager->persist($lab);
            $entityManager->flush();
            $this->addFlash('success', $message);

            return $this->redirectToRoute('app_admin_lab_index');
        }

        return $this->render('lab_admin/form.html.twig', ['lab' => $lab, 'module' => $lab->getModule(), 'form' => $form]);
    }
}
