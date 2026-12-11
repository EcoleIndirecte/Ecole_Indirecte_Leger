<?php

namespace App\Entity;

use App\Repository\UtilisateurRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;

#[ORM\Entity(repositoryClass: UtilisateurRepository::class)]
#[ORM\Table(name: 'utilisateur')]
class Utilisateur implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\Column(name: 'identifiant', length: 60)]
    private ?string $identifiant = null;

    #[ORM\Column(name: 'nom', length: 60)]
    private ?string $nom = null;

    #[ORM\Column(name: 'prenom', length: 60)]
    private ?string $prenom = null;

    #[ORM\Column(name: 'numero_tel', length: 15, nullable: true)]
    private ?string $numeroTel = null;

    #[ORM\Column(name: 'numero_etudiant', length: 20, nullable: true)]
    private ?string $numeroEtudiant = null;

    #[ORM\Column(name: 'mot_de_passe', length: 255)]
    private ?string $motDePasse = null;

    #[ORM\Column(name: 'role', length: 30)]
    private ?string $role = null;

    #[ORM\ManyToOne(targetEntity: Classe::class)]
    #[ORM\JoinColumn(name: 'id_classe', referencedColumnName: 'id_classe', nullable: false)]
    private ?Classe $classe = null;

    public function getIdentifiant(): ?string
    {
        return $this->identifiant;
    }

    public function setIdentifiant(string $identifiant): static
    {
        $this->identifiant = $identifiant;
        return $this;
    }

    public function getNom(): ?string
    {
        return $this->nom;
    }

    public function setNom(string $nom): static
    {
        $this->nom = $nom;
        return $this;
    }

    public function getPrenom(): ?string
    {
        return $this->prenom;
    }

    public function setPrenom(string $prenom): static
    {
        $this->prenom = $prenom;
        return $this;
    }

    public function getNumeroTel(): ?string
    {
        return $this->numeroTel;
    }

    public function setNumeroTel(?string $numeroTel): static
    {
        $this->numeroTel = $numeroTel;
        return $this;
    }

    public function getNumeroEtudiant(): ?string
    {
        return $this->numeroEtudiant;
    }

    public function setNumeroEtudiant(?string $numeroEtudiant): static
    {
        $this->numeroEtudiant = $numeroEtudiant;
        return $this;
    }

    public function getMotDePasse(): ?string
    {
        return $this->motDePasse;
    }

    public function setMotDePasse(string $motDePasse): static
    {
        $this->motDePasse = $motDePasse;
        return $this;
    }

    public function getRole(): ?string
    {
        return $this->role;
    }

    public function setRole(string $role): static
    {
        $this->role = $role;
        return $this;
    }

    public function getClasse(): ?Classe
    {
        return $this->classe;
    }

    public function setClasse(Classe $classe): static
    {
        $this->classe = $classe;
        return $this;
    }

    public function getUserIdentifier(): string { return $this->identifiant ?? ''; }
    public function getPassword(): ?string { return $this->motDePasse; }
    public function getRoles(): array { return ['ROLE_USER', match ($this->role) { 'admin' => 'ROLE_ADMIN', 'professeur' => 'ROLE_PROFESSEUR', default => 'ROLE_ELEVE' }]; }
    public function eraseCredentials(): void {}
}
