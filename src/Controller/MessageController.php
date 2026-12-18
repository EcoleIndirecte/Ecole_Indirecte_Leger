<?php

namespace App\Controller;

use App\Entity\Message;
use App\Entity\Utilisateur;
use App\Repository\MessageRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Request;

final class MessageController extends AbstractController
{
    #[Route('/message/{id}', name: 'app_message_index', methods: ['GET'])]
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


    #[Route('/message/ajout/{id}', name: 'app_message_add', methods: ['POST'])]
    public function addMessage(string $id, Request $request, EntityManagerInterface $em): JsonResponse
    {
        $data = $request->toArray();

        $utilisateur = $em->getRepository(Utilisateur::class)
            ->findOneBy(['identifiant' => $id]);

        if (!$utilisateur) {
            return new JsonResponse(['erreur' => 'Utilisateur introuvable'], 404);
        }

        if (empty($data['contenu'])) {
            return new JsonResponse(['erreur' => 'Message vide'], 400);
        }

        $message = new Message();

        $message->setContenu($data['contenu']);
        $message->setDateEnvoi(new \DateTimeImmutable());
        $message->setUtilisateur($utilisateur);
        $message->setClasse($utilisateur->getClasse());

        $em->persist($message);
        $em->flush();

        return new JsonResponse(['message' => 'Message ajouté'], 201);
    }

    #[Route('/message/suppression/{id}', name: 'app_message_remove', methods: ['DELETE'])]
    public function removeMessage(int $id, MessageRepository $repository, EntityManagerInterface $em): JsonResponse
    {
        $message = $repository->find($id);

        if (!$message) {
            return new JsonResponse(['erreur' => 'Message introuvable'], 404);
        }

        $em->remove($message);
        $em->flush();

        return new JsonResponse(['message' => 'Message supprimé'], 200);
    }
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