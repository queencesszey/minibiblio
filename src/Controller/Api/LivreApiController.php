<?php

namespace App\Controller\Api;

use App\Entity\Livre;
use App\Repository\CategorieRepository;
use App\Repository\LivreRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/livres')]
class LivreApiController extends AbstractController
{
    // Injection de dépendances : Symfony fournit ces outils automatiquement
    public function __construct(
        private readonly LivreRepository $livreRepository,
        private readonly CategorieRepository $categorieRepository,
        private readonly EntityManagerInterface $em,
        private readonly ValidatorInterface $validator,
    ) {
    }

    // GET /api/livres  (filtre facultatif : ?categorie=1)
    #[Route('', name: 'api_livre_index', methods: ['GET'])]
    public function index(Request $request): JsonResponse
    {
        $categorie = null;
        $categorieId = $request->query->getInt('categorie');
        if ($categorieId > 0) {
            $categorie = $this->categorieRepository->find($categorieId);
            if ($categorie === null) {
                return $this->json(['erreur' => 'Catégorie introuvable.'], 404);
            }
        }

        $livres = $this->livreRepository->findAvecCategorie($categorie);

        return $this->json(array_map($this->livreEnTableau(...), $livres));
    }

    // GET /api/livres/{id}
    #[Route('/{id}', name: 'api_livre_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $livre = $this->livreRepository->find($id);
        if ($livre === null) {
            return $this->json(['erreur' => 'Livre introuvable.'], 404);
        }

        return $this->json($this->livreEnTableau($livre));
    }

    // POST /api/livres
    #[Route('', name: 'api_livre_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $livre = new Livre();

        $erreur = $this->remplirDepuisJson($livre, $request);
        if ($erreur !== null) {
            return $erreur; // 400
        }

        $this->em->persist($livre);
        $this->em->flush();

        return $this->json($this->livreEnTableau($livre), 201);
    }

    // PUT /api/livres/{id}
    #[Route('/{id}', name: 'api_livre_update', requirements: ['id' => '\d+'], methods: ['PUT'])]
    public function update(int $id, Request $request): JsonResponse
    {
        $livre = $this->livreRepository->find($id);
        if ($livre === null) {
            return $this->json(['erreur' => 'Livre introuvable.'], 404);
        }

        $erreur = $this->remplirDepuisJson($livre, $request);
        if ($erreur !== null) {
            $this->em->refresh($livre); // on annule les modifs faites en mémoire
            return $erreur; // 400
        }

        $this->em->flush();

        return $this->json($this->livreEnTableau($livre));
    }

    // DELETE /api/livres/{id}
    #[Route('/{id}', name: 'api_livre_delete', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    public function delete(int $id): Response
    {
        $livre = $this->livreRepository->find($id);
        if ($livre === null) {
            return $this->json(['erreur' => 'Livre introuvable.'], 404);
        }

        $this->em->remove($livre);
        $this->em->flush();

        return new Response(null, 204); // 204 = succès, sans contenu
    }

    /**
     * Transforme un Livre en tableau simple → évite les références circulaires
     * (Livre → Categorie → livres → Livre → ...).
     */
    private function livreEnTableau(Livre $livre): array
    {
        return [
            'id' => $livre->getId(),
            'titre' => $livre->getTitre(),
            'auteur' => $livre->getAuteur(),
            'annee' => $livre->getAnnee(),
            'resume' => $livre->getResume(),
            'categorie' => [
                'id' => $livre->getCategorie()?->getId(),
                'nom' => $livre->getCategorie()?->getNom(),
            ],
        ];
    }

    /**
     * Lit le JSON, remplit le livre, puis le valide avec les MÊMES règles
     * que le formulaire (les #[Assert] de l'entité Livre).
     * Renvoie null si tout va bien, sinon une réponse 400.
     */
    private function remplirDepuisJson(Livre $livre, Request $request): ?JsonResponse
    {
        try {
            $donnees = $request->toArray();
        } catch (\Throwable) {
            return $this->json(['erreur' => 'Le corps de la requête doit être un JSON valide.'], 400);
        }

        $erreurs = [];

        foreach (['titre' => 'setTitre', 'auteur' => 'setAuteur', 'resume' => 'setResume'] as $champ => $setter) {
            $valeur = $donnees[$champ] ?? null;
            if ($valeur !== null && !is_string($valeur)) {
                $erreurs[$champ] = 'Ce champ doit être une chaîne de caractères.';
                continue;
            }
            $livre->$setter($valeur);
        }

        $annee = $donnees['annee'] ?? null;
        if ($annee !== null && !is_int($annee)) {
            $erreurs['annee'] = "L'année doit être un nombre entier.";
        } else {
            $livre->setAnnee($annee);
        }

        $categorieId = $donnees['categorieId'] ?? null;
        if ($categorieId === null) {
            $livre->setCategorie(null);
        } elseif (!is_int($categorieId)) {
            $erreurs['categorieId'] = "L'identifiant de catégorie doit être un nombre entier.";
        } else {
            $categorie = $this->categorieRepository->find($categorieId);
            if ($categorie === null) {
                $erreurs['categorieId'] = "La catégorie n°$categorieId n'existe pas.";
            } else {
                $livre->setCategorie($categorie);
            }
        }

        // MÊME validation que le formulaire
        foreach ($this->validator->validate($livre) as $violation) {
            $champ = $violation->getPropertyPath() === 'categorie' ? 'categorieId' : $violation->getPropertyPath();
            $erreurs[$champ] ??= $violation->getMessage();
        }

        if ($erreurs !== []) {
            return $this->json(['erreurs' => $erreurs], 400);
        }

        return null;
    }
}
