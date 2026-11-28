<?php

namespace App\Controller;

use App\Entity\Category;
use App\Entity\Course;
use App\Form\CourseType;
use App\Repository\CourseRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class CourseController extends AbstractController
{
    #[Route('/cours/categorie/{id}', name: 'app_course_by_category', methods: ['GET'])]
    public function byCategory(Category $category, CourseRepository $courseRepository): Response
    {
        $courses = $courseRepository->findBy(
            ['category' => $category],
            ['createdAt' => 'DESC']
        );

        return $this->render('course/index.html.twig', [
            'category' => $category,
            'courses' => $courses,
        ]);
    }

    #[Route('/admin/categorie/{id}/cours/ajouter', name: 'app_admin_course_new', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function new(
        Category $category,
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        $course = new Course();
        $course->setCategory($category);

        $form = $this->createForm(CourseType::class, $course);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($course);
            $entityManager->flush();

            $this->addFlash('success', 'Le cours a été ajouté avec succès.');

            return $this->redirectToRoute('app_course_by_category', [
                'id' => $category->getId(),
            ]);
        }

        return $this->render('course/new.html.twig', [
            'category' => $category,
            'form' => $form,
        ]);
    }

    #[Route('/cours/detail/{id}', name: 'app_course_show', methods: ['GET'])]
    public function show(Course $course): Response
    {
        $modules = $this->getUser()
            ? $course->getModules()
            : [];

        return $this->render('course/show.html.twig', [
            'course' => $course,
            'modules' => $modules,
        ]);
    }
}