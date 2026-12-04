<?php

namespace App\Controller;

use App\Repository\UtilisateursRepository;
use App\Repository\EmploiDuTempsRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

final class TestController extends AbstractController
{
    #[Route('/Emploie/{id}', name: 'app_Emploie_index')]
    public function index(
        string $id,
        UtilisateursRepository $utilisateurRepo,
        EmploiDuTempsRepository $emploiRepo
    ): JsonResponse {
        // find() cherche directement sur la clé primaire (identifiant)
        $utilisateur = $utilisateurRepo->find($id);

        if (!$utilisateur) {
            return $this->json(['erreur' => 'Utilisateur introuvable'], 404);
        }

        // On utilise la propriété PHP 'classe' (et non 'id_classe')
        $emploiDuTemps = $emploiRepo->findBy([
            'classe' => $utilisateur->getClasse(),
        ]);

        return $this->json($emploiDuTemps);
    }
}
