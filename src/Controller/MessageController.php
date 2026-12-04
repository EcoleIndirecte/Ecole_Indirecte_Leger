<?php

namespace App\Controller;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class MessageController extends AbstractController
{
    #[Route('/message/{id}', name: 'app_emploie_index')]
    public function message(string $id, Connection $conn): Response
    {
        $sql = 'SELECT m.id_message, m.contenu, m.date_envoi
        FROM utilisateur u, Classe c, Message m
        WHERE u.id_classe = c.id_classe
        AND m.id_classe = c.id_classe
        AND u.identifiant = :id
';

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


    #[Route('/message/ajout/{id}', name: 'app_emploie_index')]
    public function Ajout_message(string $id, Connection $conn): Response
    {
        $sql = 'SELECT m.id_message, m.contenu, m.date_envoi
        FROM utilisateur u, Classe c, Message m
        WHERE u.id_classe = c.id_classe
        AND m.id_classe = c.id_classe
        AND u.identifiant = :id
';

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
