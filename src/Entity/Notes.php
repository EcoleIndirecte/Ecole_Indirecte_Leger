<?php

namespace App\Entity;

use App\Repository\NotesRepository;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\Mapping\Column;

#[ORM\Entity(repositoryClass: NotesRepository::class)]
#[ORM\Table(name: 'Note')]
class Notes
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'id_note')]
    private ?int $idNote = null;

    #[ORM\Column(name: 'valeur', type: 'decimal', scale: 2)]
    private ?string $valeur = null;

    #[ORM\Column(name: 'coefficient', type: "decimal", scale: "1")]
    private ?string $coefficient = null;

    #[ORM\Column(name: 'appreciation', type: 'text', nullable: true)]
    private ?string $appreciation = null;

    #[ORM\Column(name: 'matiere', length: 60)]
    private ?string $matiere = null;

    #[ORM\Column(name: 'date_evaluation', type: 'date_immutable')]
    private ?\DateTimeImmutable $dateEvaluation = null;

    #[ORM\ManyToOne(targetEntity: Utilisateur::class)]
    #[ORM\JoinColumn(name: 'identifiant', referencedColumnName: 'identifiant', nullable: false)]
    private ?Utilisateur $utilisateur = null;
    public function getIdNote(): ?int
    {
        return $this->idNote;
    }

    public function setIdNote(int $idNote): static
    {
        $this->idNote = $idNote;
        return $this;
    }

    public function getValeur(): ?string
    {
        return $this->valeur;
    }

    public function setValeur(string $valeur): static
    {
        $this->valeur = $valeur;
        return $this;
    }

    public function getCoefficient(): ?string
    {
        return $this->coefficient;
    }

    public function setCoefficient(string $coefficient): static
    {
        $this->coefficient = $coefficient;
        return $this;
    }

    public function getAppreciation(): ?string
    {
        return $this->appreciation;
    }

    public function setAppreciation(?string $appreciation): static
    {
        $this->appreciation = $appreciation;
        return $this;
    }

    public function getMatiere(): ?string
    {
        return $this->matiere;
    }

    public function setMatiere(string $matiere): static
    {
        $this->matiere = $matiere;
        return $this;
    }

    public function getDateEvaluation(): ?\DateTimeImmutable
    {
        return $this->dateEvaluation;
    }

    public function setDateEvaluation(\DateTimeImmutable $dateEvaluation): static
    {
        $this->dateEvaluation = $dateEvaluation;
        return $this;
    }

    public function getUtilisateur(): ?Utilisateur
    {
        return $this->utilisateur;
    }

    public function setUtilisateur(Utilisateur $utilisateur): static
    {
        $this->utilisateur = $utilisateur;
        return $this;
    }
}