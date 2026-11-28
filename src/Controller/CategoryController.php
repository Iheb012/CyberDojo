<?php

namespace App\Controller;

use App\Entity\Category;
use App\Repository\CategoryRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class CategoryController extends AbstractController
{
    #[Route('/cours', name: 'app_courses')]
    public function index(Request $request, CategoryRepository $categoryRepository): Response
    {
        $categories = $categoryRepository->findBy([], ['name' => 'ASC']);
        $selectedId = $request->query->getInt('category');
        $selectedCategory = $selectedId > 0
            ? $categoryRepository->find($selectedId)
            : null;

        return $this->render('category/index.html.twig', [
            'categories' => $categories,
            'selectedCategory' => $selectedCategory,
        ]);
    }

    #[Route('/admin/categories/new', name: 'app_admin_category_new', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('create_category', (string) $request->request->get('_csrf_token'))) {
                throw $this->createAccessDeniedException('Jeton CSRF invalide.');
            }

            $name = trim((string) $request->request->get('name'));
            $description = trim((string) $request->request->get('description'));

            if ($name === '') {
                $this->addFlash('error', 'Le nom de la catégorie est obligatoire.');
            } else {
                $category = new Category();
                $category->setName($name);
                $category->setDescription($description !== '' ? $description : null);

                $entityManager->persist($category);
                $entityManager->flush();

                $this->addFlash('success', 'Catégorie ajoutée avec succès.');

                return $this->redirectToRoute('app_courses');
            }
        }

        return $this->render('category/new.html.twig');
    }
}