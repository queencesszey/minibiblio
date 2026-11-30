<?php

namespace App\Controller;

use App\Entity\Categorie;
use App\Form\CategorieType;
use App\Repository\CategorieRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/categories')]
class CategorieController extends AbstractController
{
    #[Route('', name: 'categorie_index', methods: ['GET'])]
    public function index(CategorieRepository $categorieRepository): Response
    {
        return $this->render('categorie/index.html.twig', [
            'categories' => $categorieRepository->findBy([], ['nom' => 'ASC']),
        ]);
    }

    #[Route('/nouvelle', name: 'categorie_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $categorie = new Categorie();                                // 1. objet vide
        $form = $this->createForm(CategorieType::class, $categorie); // 2. formulaire lié à l'objet
        $form->handleRequest($request);                              // 3. remplit l'objet si envoyé

        if ($form->isSubmitted() && $form->isValid()) {             // 4. envoyé ET valide ?
            $em->persist($categorie);                                // 5. "Doctrine, surveille-le"
            $em->flush();                                            // 6. INSERT en base

            $this->addFlash('success', 'Catégorie « '.$categorie->getNom().' » créée.');

            return $this->redirectToRoute('categorie_index');        // 7. redirection
        }

        return $this->render('categorie/new.html.twig', ['form' => $form]);
    }
}
