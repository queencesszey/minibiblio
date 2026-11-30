<?php

namespace App\Controller;

use App\Entity\Livre;
use App\Form\LivreType;
use App\Repository\CategorieRepository;
use App\Repository\LivreRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/livres')]
class LivreController extends AbstractController
{
    // LISTE (+ filtre facultatif : /livres?categorie=2)
    #[Route('', name: 'livre_index', methods: ['GET'])]
    public function index(Request $request, LivreRepository $livreRepository, CategorieRepository $categorieRepository): Response
    {
        $categorieId = $request->query->getInt('categorie');
        $categorieChoisie = $categorieId > 0 ? $categorieRepository->find($categorieId) : null;

        return $this->render('livre/index.html.twig', [
            'livres' => $livreRepository->findAvecCategorie($categorieChoisie),
            'categories' => $categorieRepository->findBy([], ['nom' => 'ASC']),
            'categorieChoisie' => $categorieChoisie,
        ]);
    }

    // CRÉATION : même schéma que pour les catégories
    #[Route('/nouveau', name: 'livre_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $livre = new Livre();
        $form = $this->createForm(LivreType::class, $livre);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($livre);
            $em->flush();
            $this->addFlash('success', 'Le livre a bien été ajouté.');

            return $this->redirectToRoute('livre_show', ['id' => $livre->getId()]);
        }

        return $this->render('livre/new.html.twig', ['form' => $form]);
    }

    // DÉTAIL : Symfony trouve seul le Livre grâce à {id} (404 automatique s'il n'existe pas)
    #[Route('/{id}', name: 'livre_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Livre $livre): Response
    {
        return $this->render('livre/show.html.twig', ['livre' => $livre]);
    }

    // MODIFICATION : pas de persist() car l'objet vient déjà de la base
    #[Route('/{id}/modifier', name: 'livre_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Livre $livre, Request $request, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(LivreType::class, $livre);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success', 'Le livre a bien été modifié.');

            return $this->redirectToRoute('livre_show', ['id' => $livre->getId()]);
        }

        return $this->render('livre/edit.html.twig', ['livre' => $livre, 'form' => $form]);
    }

    // SUPPRESSION : uniquement en POST, protégée par un jeton CSRF
    #[Route('/{id}/supprimer', name: 'livre_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Livre $livre, Request $request, EntityManagerInterface $em): Response
    {
        if ($this->isCsrfTokenValid('supprimer'.$livre->getId(), $request->getPayload()->getString('_token'))) {
            $em->remove($livre);
            $em->flush();
            $this->addFlash('success', 'Le livre a bien été supprimé.');
        }

        return $this->redirectToRoute('livre_index');
    }
}
