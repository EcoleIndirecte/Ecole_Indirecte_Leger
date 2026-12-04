<?php

namespace App\Controller;
use Doctrine\DBAL\Connection;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class EmploieDuTempsController extends AbstractController
{
    #[Route('/emploie/{id}', name: 'app_emploie_index')]
    public function Emploie_temps(string $id, Connection $conn): Response
    {
        $sql = 'SELECT e.id_emploi_du_temps, e.matiere, e.jour, e.heure_debut, e.heure_fin, e.salle_de_cours
        FROM utilisateur u, Classe c, Emploi_du_temps e
        WHERE u.id_classe = c.id_classe
        AND e.id_classe = c.id_classe
        AND u.identifiant = :id';

        // Envoie de la requête à la base de données
        $resultSet = $conn->executeQuery($sql, ['id' => $id]);

        // Récupère un tableau de lignes associatives : [['nom' => 'Dupont'], ...]
        $utilisateurs = $resultSet->fetchAllAssociative();


        // Affichage Web
        return new Response(
            // permet de transformer les données du tableau PHP en JSON
            json_encode($utilisateurs)
        );
    }
}
