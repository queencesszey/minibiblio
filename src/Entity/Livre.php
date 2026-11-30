<?php

namespace App\Entity;

use App\Repository\LivreRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

#[ORM\Entity(repositoryClass: LivreRepository::class)]
class Livre
{
    public const ANNEE_MIN = 1450;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Le titre est obligatoire.')]
    private ?string $titre = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: "L'auteur est obligatoire.")]
    private ?string $auteur = null;

    #[ORM\Column]
    #[Assert\NotNull(message: "L'année est obligatoire.")]
    private ?int $annee = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $resume = null;

    #[ORM\ManyToOne(inversedBy: 'livres')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'La catégorie est obligatoire.')]
    private ?Categorie $categorie = null;

    /**
     * L'année max change chaque année : impossible de l'écrire "en dur"
     * dans un attribut, donc on vérifie ici. Appelé automatiquement à
     * chaque validation (formulaire ET API).
     */
    #[Assert\Callback]
    public function validerAnnee(ExecutionContextInterface $context): void
    {
        if ($this->annee === null) {
            return;
        }
        $anneeCourante = (int) date('Y');
        if ($this->annee < self::ANNEE_MIN || $this->annee > $anneeCourante) {
            $context->buildViolation(sprintf(
                "L'année doit être comprise entre %d et %d.",
                self::ANNEE_MIN,
                $anneeCourante
            ))->atPath('annee')->addViolation();
        }
    }

    public function getId(): ?int { return $this->id; }

    public function getTitre(): ?string { return $this->titre; }
    public function setTitre(?string $titre): static { $this->titre = $titre; return $this; }

    public function getAuteur(): ?string { return $this->auteur; }
    public function setAuteur(?string $auteur): static { $this->auteur = $auteur; return $this; }

    public function getAnnee(): ?int { return $this->annee; }
    public function setAnnee(?int $annee): static { $this->annee = $annee; return $this; }

    public function getResume(): ?string { return $this->resume; }
    public function setResume(?string $resume): static { $this->resume = $resume; return $this; }

    public function getCategorie(): ?Categorie { return $this->categorie; }
    public function setCategorie(?Categorie $categorie): static { $this->categorie = $categorie; return $this; }
}
