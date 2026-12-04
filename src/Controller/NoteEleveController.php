<?php

namespace App\Controller;

use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class NoteEleveController extends AbstractController
{
    #[Route('/utilisateurs/{id}', name: 'app_utilisateurs_index')]
    public function index(string $id, Connection $conn): Response
    {
        $sql = 'SELECT u.nom, u.prenom, n.valeur, n.coefficient FROM utilisateur u, Note n WHERE n.identifiant = u.identifiant AND u.identifiant = :id' ;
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
