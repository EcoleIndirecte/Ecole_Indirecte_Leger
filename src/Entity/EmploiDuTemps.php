<?php

namespace App\Entity;

use App\Repository\EmploiDuTempsRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: EmploiDuTempsRepository::class)]
#[ORM\Table(name: 'Emploi_du_temps')]
class EmploiDuTemps
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'id_emploi_du_temps')]
    private ?int $idEmploiDuTemps = null;

    #[ORM\Column(length: 100)]
    private ?string $matiere = null;

    #[ORM\Column(length: 50)]
    private ?string $jour = null;

    #[ORM\Column(name: 'heure_debut', length: 20)]
    private ?string $heureDebut = null;

    #[ORM\Column(name: 'heure_fin', length: 20)]
    private ?string $heureFin = null;

    #[ORM\Column(name: 'salle_de_cours', length: 50)]
    private ?string $salleDeCours = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'id_classe', referencedColumnName: 'id_classe', nullable: false)]
    private ?Classe $classe = null;

    public function getIdEmploiDuTemps(): ?int
    {
        return $this->idEmploiDuTemps;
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

    public function getJour(): ?string
    {
        return $this->jour;
    }

    public function setJour(string $jour): static
    {
        $this->jour = $jour;
        return $this;
    }

    public function getHeureDebut(): ?string
    {
        return $this->heureDebut;
    }

    public function setHeureDebut(string $heureDebut): static
    {
        $this->heureDebut = $heureDebut;
        return $this;
    }

    public function getHeureFin(): ?string
    {
        return $this->heureFin;
    }

    public function setHeureFin(string $heureFin): static
    {
        $this->heureFin = $heureFin;
        return $this;
    }

    public function getSalleDeCours(): ?string
    {
        return $this->salleDeCours;
    }

    public function setSalleDeCours(string $salleDeCours): static
    {
        $this->salleDeCours = $salleDeCours;
        return $this;
    }

    public function getClasse(): ?Classe
    {
        return $this->classe;
    }

    public function setClasse(?Classe $classe): static
    {
        $this->classe = $classe;
        return $this;
    }
}
