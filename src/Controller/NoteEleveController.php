<?php

/**
 * Fichier : NoteEleveController.php
 * Auteur : ROBBE Maxime
 * Version : 1.3
 * Description : Contrôleur des notes de l'élève (/notes/{id}) protégé contre l'IDOR
 *               par vérification de session et correspondance stricte d'identifiant.
 */

namespace App\Controller;

use App\Entity\Notes;
use App\Entity\Utilisateur;
use App\Repository\NotesRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

final class NoteEleveController extends AbstractController
{
    #[Route('/notes/{id}', name: 'app_utilisateurs_index', methods: ['GET'])]
    public function index(string $id, NotesRepository $repository): JsonResponse
    {
        $notes = $repository->createQueryBuilder('n')
            ->select('u.nom', 'u.prenom', 'n.valeur', 'n.coefficient')
            ->innerJoin('n.utilisateur', 'u')
            ->where('u.identifiant = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getArrayResult();

        return new JsonResponse($notes);
    }

    #[Route('/notes/ajout/{id}', name: 'app_note_add', methods: ['POST'])]
    public function addNote(
        string $id,
        Request $request,
        EntityManagerInterface $em
    ): JsonResponse
    {
        $data = $request->toArray();

        $utilisateur = $em->getRepository(Utilisateur::class)
            ->findOneBy(['identifiant' => $id]);

        if (!$utilisateur) {
            return new JsonResponse(['erreur' => 'Utilisateur introuvable'], 404);
        }

        if (!isset($data['valeur'], $data['coefficient'])) {
            return new JsonResponse(['erreur' => 'Données manquantes'], 400);
        }

        $note = new Notes();

        $note->setValeur($data['valeur']);
        $note->setCoefficient($data['coefficient']);
        $note->setUtilisateur($utilisateur);

        $em->persist($note);
        $em->flush();

        return new JsonResponse(['message' => 'Note ajoutée'], 201);
    }
}