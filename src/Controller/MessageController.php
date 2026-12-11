<?php

namespace App\Controller;
use Doctrine\DBAL\Connection;
use App\Repository\MessageRepository;
use App\Entity\Utilisateur;
use App\Entity\Message;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

final class MessageController extends AbstractController
{
    #[Route('/message/{id}', name: 'app_message_index')]
    public function message(string $id, MessageRepository $repository): JsonResponse
    {
        $messages = $repository->createQueryBuilder('m')
            ->select('m.idMessage', 'm.contenu', 'm.dateEnvoi')
            ->innerJoin('m.classe', 'c')
            ->innerJoin(Utilisateur::class, 'u', 'WITH', 'u.classe = c')
            ->where('u.identifiant = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getArrayResult();

        return new JsonResponse($messages);
    }


    // #[Route('/message/ajout/{id}', name: 'app_message_add')]

}

// --- SQL caca ---
// public function message(string $id, Connection $conn): Response
//     {
//         $sql = 'SELECT m.id_message, m.contenu, m.date_envoi
//         FROM utilisateur u, Classe c, Message m
//         WHERE u.id_classe = c.id_classe
//         AND m.id_classe = c.id_classe
//         AND u.identifiant = :id';

//         // Envoie de la requête à la base de données
//         $resultSet = $conn->executeQuery($sql, ['id' => $id]);

//         // Récupère un tableau de lignes associatives : [['nom' => 'Dupont'], ...]
//         $utilisateurs = $resultSet->fetchAllAssociative();


//         // Affichage Web
//         return new Response(
//             // permet de transformer les données du tableau PHP en JSON
//             json_encode($utilisateurs)
//         );
//     }
// ----------------
// public function Ajout_message(string $id, Connection $conn): Response
// {
//     $sql = 'SELECT m.id_message, m.contenu, m.date_envoi
//     FROM utilisateur u, Classe c, Message m
//     WHERE u.id_classe = c.id_classe
//     AND m.id_classe = c.id_classe
//     AND u.identifiant = :id';

//     // Envoie de la requête à la base de données
//     $resultSet = $conn->executeQuery($sql, ['id' => $id]);

//     // Récupère un tableau de lignes associatives : [['nom' => 'Dupont'], ...]
//     $utilisateurs = $resultSet->fetchAllAssociative();


//     // Affichage Web
//     return new Response(
//         // permet de transformer les données du tableau PHP en JSON
//         json_encode($utilisateurs)
//     );
// }