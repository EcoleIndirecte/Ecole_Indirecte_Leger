<?php

namespace App\Controller;

use App\Entity\Utilisateur;
use App\Repository\EmploiDuTempsRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

final class EmploieDuTempsController extends AbstractController
{
    #[Route('/emploie/{id}', name: 'app_emploie_index')]
    public function index(string $id, EmploiDuTempsRepository $repository): JsonResponse
    {
        $cours = $repository->findAll();

        return $this->json(array_map(static fn($c) => [
            'id_emploi_du_temps' => $c->getIdEmploiDuTemps(),
            'matiere' => $c->getMatiere(),
            'jour' => $c->getJour(),
            'heure_debut' => $c->getHeureDebut(),
            'heure_fin' => $c->getHeureFin(),
            'salle_de_cours' => $c->getSalleDeCours(),
        ], $cours));
    }
}