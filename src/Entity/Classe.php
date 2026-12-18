<?php

namespace App\Entity;

use App\Repository\ClasseRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ClasseRepository::class)]
#[ORM\Table(name: 'Classe')]
class Classe
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'id_classe')]
    private ?int $idClasse = null;

    #[ORM\Column(name: 'nom_classe', length: 100)]
    private ?string $nomClasse = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'numero_tel', referencedColumnName: 'numero_tel', nullable: false)]
    private ?Etablissement $etablissement = null;

    public function getIdClasse(): ?int
    {
        return $this->idClasse;
    }

    public function getNomClasse(): ?string
    {
        return $this->nomClasse;
    }

    public function setNomClasse(string $nomClasse): static
    {
        $this->nomClasse = $nomClasse;
        return $this;
    }

    public function getEtablissement(): ?Etablissement
    {
        return $this->etablissement;
    }

    public function setEtablissement(?Etablissement $etablissement): static
    {
        $this->etablissement = $etablissement;
        return $this;
    }
}
