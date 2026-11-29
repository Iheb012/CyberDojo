<?php

namespace App\Controller;

use App\Entity\Course;
use App\Entity\Module;
use App\Form\ModuleType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\String\Slugger\SluggerInterface;

final class ModuleController extends AbstractController
{
    #[Route('/admin/cours/{id}/module/ajouter', name: 'app_admin_module_new', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function new(
        Course $course,
        Request $request,
        EntityManagerInterface $entityManager,
        SluggerInterface $slugger,
        #[Autowire('%kernel.project_dir%/public/uploads/modules')] string $modulesDirectory
    ): Response {
        $module = new Module();
        $module->setCourse($course);
        $module->setOrdre($course->getModules()->count() + 1);

        $form = $this->createForm(ModuleType::class, $module);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var UploadedFile|null $pdfFile */
            $pdfFile = $form->get('fichierPdf')->getData();

            if ($pdfFile) {
                $originalFilename = pathinfo($pdfFile->getClientOriginalName(), PATHINFO_FILENAME);
                $safeFilename = $slugger->slug($originalFilename);
                $newFilename = $safeFilename . '-' . uniqid() . '.' . $pdfFile->guessExtension();

                try {
                    $pdfFile->move($modulesDirectory, $newFilename);
                    $module->setFichierPdf($newFilename);
                } catch (FileException $e) {
                    $this->addFlash('error', 'Impossible de déplacer le fichier PDF vers public/uploads/modules.');
                }
            }

            $entityManager->persist($module);
            $entityManager->flush();

            $this->addFlash('success', 'Le module a été ajouté au cours.');

            return $this->redirectToRoute('app_course_show', [
                'id' => $course->getId(),
            ]);
        }

        return $this->render('module/new.html.twig', [
            'course' => $course,
            'form' => $form,
        ]);
    }

    #[Route('/admin/module/{id}/modifier', name: 'app_admin_module_edit', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function edit(
        Module $module,
        Request $request,
        EntityManagerInterface $entityManager,
        SluggerInterface $slugger,
        #[Autowire('%kernel.project_dir%/public/uploads/modules')] string $modulesDirectory
    ): Response {
        $course = $module->getCourse();
        $form = $this->createForm(ModuleType::class, $module);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var UploadedFile|null $pdfFile */
            $pdfFile = $form->get('fichierPdf')->getData();

            if ($pdfFile) {
                $originalFilename = pathinfo($pdfFile->getClientOriginalName(), PATHINFO_FILENAME);
                $safeFilename = $slugger->slug($originalFilename);
                $newFilename = $safeFilename . '-' . uniqid() . '.' . $pdfFile->guessExtension();

                try {
                    $pdfFile->move($modulesDirectory, $newFilename);
                    $module->setFichierPdf($newFilename);
                } catch (FileException $e) {
                    $this->addFlash('error', 'Impossible de déplacer le fichier PDF vers public/uploads/modules.');
                }
            }

            $entityManager->flush();

            $this->addFlash('success', 'Le module a été mis à jour.');

            return $this->redirectToRoute('app_module_show', [
                'id' => $module->getId(),
            ]);
        }

        return $this->render('module/edit.html.twig', [
            'module' => $module,
            'course' => $course,
            'form' => $form,
        ]);
    }

    #[Route('/cours/module/{id}', name: 'app_module_show', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function show(Module $module): Response
    {
        return $this->render('module/show.html.twig', [
            'module' => $module,
            'course' => $module->getCourse(),
        ]);
    }
}