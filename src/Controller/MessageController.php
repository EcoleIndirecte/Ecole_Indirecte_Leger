<?php

/**
 * Fichier : MessageController.php
 * Auteur : ROBBE Maxime
 * Version : 1.6
 * Description : Contrôleur des messages de classe (lecture et ajout) protégé
 *               contre l'IDOR, avec transmission des URLs de navigation et de
 *               déconnexion vers la vue Twig.
 * Note de survie : un bouton Profil qui mène à `#`, c'est comme un volant débranché sur circuit.
 */

namespace App\Controller;

use App\Entity\Message;
use App\Entity\Utilisateur;
use App\Repository\MessageRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Exception\JsonException;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class MessageController extends AbstractController
{
    // Récupération des messages de sa propre classe
    #[Route('/message', name: 'app_message_index', methods: ['GET'])]
    public function message(MessageRepository $repository): JsonResponse
    {
        $utilisateur = $this->getUser();

        if (!$utilisateur instanceof Utilisateur) {
            return new JsonResponse([
                'erreur' => 'Utilisateur non authentifié'
            ], 401);
        }

        if (!$utilisateur->getClasse()) {
            return new JsonResponse([
                'erreur' => 'Aucune classe attribuée'
            ], 403);
        }

        $messages = $repository->createQueryBuilder('m')
            ->select('m.idMessage', 'm.contenu', 'm.dateEnvoi')
            ->where('m.classe = :classe')
            ->setParameter('classe', $utilisateur->getClasse())
            ->orderBy('m.dateEnvoi', 'DESC')
            ->setMaxResults(100)
            ->getQuery()
            ->getArrayResult();

        return new JsonResponse($messages);
    }

    // Ajout d'un message
    #[Route('/message/ajout', name: 'app_message_add', methods: ['POST'])]
    public function addMessage(
        Request $request,
        EntityManagerInterface $em
    ): JsonResponse
    {
        $utilisateur = $this->getUser();

        if (!$utilisateur instanceof Utilisateur) {
            return new JsonResponse([
                'erreur' => 'Utilisateur non authentifié'
            ], 401);
        }

        if (!$utilisateur->getClasse()) {
            return new JsonResponse([
                'erreur' => 'Aucune classe attribuée'
            ], 403);
        }

        // Vérification du JSON
        try {
            $data = $request->toArray();
        } catch (JsonException $e) {
            return new JsonResponse([
                'erreur' => 'JSON invalide'
            ], 400);
        }

        // Vérification du type de contenu
        if (!isset($data['contenu']) || !is_string($data['contenu'])) {
            return new JsonResponse([
                'erreur' => 'Contenu invalide'
            ], 400);
        }

        $contenu = trim($data['contenu']);

        // Interdire les messages vides
        if ($contenu === '') {
            return new JsonResponse([
                'erreur' => 'Message vide'
            ], 400);
        }

        // Limiter la taille du message
        if (mb_strlen($contenu) > 1000) {
            return new JsonResponse([
                'erreur' => '1000 caractères maximum'
            ], 400);
        }

        $message = new Message();

        $message->setContenu($contenu);
        $message->setDateEnvoi(new \DateTimeImmutable());
        $message->setUtilisateur($utilisateur);
        $message->setClasse($utilisateur->getClasse());

        $em->persist($message);
        $em->flush();

        return new JsonResponse([
            'message' => 'Message ajouté'
        ], 201);
    }

    // Suppression d'un message
    #[Route(
        '/message/suppression/{id}',
        name: 'app_message_remove',
        requirements: ['id' => '\d+'],
        methods: ['DELETE']
    )]
    public function removeMessage(
        int $id,
        MessageRepository $repository,
        EntityManagerInterface $em
    ): JsonResponse
    {
        $utilisateur = $this->getUser();

        if (!$utilisateur instanceof Utilisateur) {
            return new JsonResponse([
                'erreur' => 'Utilisateur non authentifié'
            ], 401);
        }

        $message = $repository->find($id);

        if (!$message) {
            return new JsonResponse([
                'erreur' => 'Message introuvable'
            ], 404);
        }

        // Seul l'auteur ou un administrateur peut supprimer
        if (
            $message->getUtilisateur() !== $utilisateur
            && !$this->isGranted('ROLE_ADMIN')
        ) {
            return new JsonResponse([
                'erreur' => 'Suppression non autorisée'
            ], 403);
        }

        $em->remove($message);
        $em->flush();

        return new JsonResponse([
            'message' => 'Message supprimé'
        ], 200);
    }
}
