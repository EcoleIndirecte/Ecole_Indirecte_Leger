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

use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Attribute\Route;

final class MessageController extends AbstractController
{
    // Base de données attendue pour éviter toute ambiguïté côté SQL
    private const NOM_BASE_ATTENDUE = 'Ecole_Indirecte';

    // Délai maximal d'inactivité de session (30 minutes)
    private const DELAI_INACTIVITE_SECONDES = 1800;

    /**
     * Affiche les messages de la classe de l'élève connecté ainsi que la navigation complète.
     * Route : /message/{id}
     */
    #[Route('/message/{id}', name: 'app_affich_message', methods: ['GET'])]
    public function message(string $id, Connection $conn, SessionInterface $session): Response
    {
        // Vérifie que la session est active et non expirée
        $sessionId = $this->verifierSession($session);
        if ($sessionId === null) {
            $this->addFlash('info', 'Veuillez vous connecter pour consulter vos messages.');

            return $this->redirectToRoute('app_authentification');
        }

        // Garde-fou anti-IDOR : interdit la lecture des messages d'un autre compte
        if ($id !== $sessionId) {
            throw $this->createAccessDeniedException('Vous ne pouvez pas consulter les messages d’un autre utilisateur.');
        }

        // Récupération des informations de l'élève connecté
        $eleve = $conn->fetchAssociative(
            sprintf('SELECT identifiant, nom, prenom, id_classe FROM `%s`.`utilisateur` WHERE identifiant = :id', self::NOM_BASE_ATTENDUE),
            ['id' => $sessionId]
        ) ?: [
            'identifiant' => $sessionId,
            'nom' => '',
            'prenom' => '',
            'id_classe' => null,
        ];

        // Récupération des messages associés à la classe de l'élève connecté
        $sql = sprintf(
            'SELECT m.id_message, m.contenu, m.date_envoi, m.identifiant
             FROM `%s`.`utilisateur` u
             INNER JOIN `%s`.`Classe` c ON u.id_classe = c.id_classe
             INNER JOIN `%s`.`Message` m ON m.id_classe = c.id_classe
             WHERE u.identifiant = :id
             ORDER BY m.date_envoi DESC, m.id_message DESC',
            self::NOM_BASE_ATTENDUE,
            self::NOM_BASE_ATTENDUE,
            self::NOM_BASE_ATTENDUE
        );

        $messages = $conn->fetchAllAssociative($sql, ['id' => $sessionId]);

        // Centralise les routes de navigation pour éviter les liens morts (#) dans Twig
        $urls = [
            'accueil' => $this->generateUrl('app_accueil'),
            'edt' => $this->generateUrl('app_emploie_index', ['id' => $sessionId]),
            'notes' => $this->generateUrl('app_utilisateurs_index', ['id' => $sessionId]),
            'message' => $this->generateUrl('app_affich_message', ['id' => $sessionId]),
            'profil' => $this->generateUrl('app_espace_eleve'),
            'deconnexion' => $this->generateUrl('app_deconnexion'),
        ];

        return $this->render('message/index.html.twig', [
            'messages' => $messages,
            'eleve' => $eleve,
            'user_id' => $sessionId,
            'identifiant_session' => $sessionId,
            'urls' => $urls,
            'logout_url' => $urls['deconnexion'],
        ]);
    }

    /**
     * Ajoute un message dans la classe de l'élève connecté (format JSON).
     * Route : /message/ajout/{id}
     */
    #[Route('/message/ajout/{id}', name: 'app_ajout_message', methods: ['POST'])]
    public function ajoutMessage(string $id, Request $request, Connection $conn, SessionInterface $session): Response
    {
        // Vérification de la session (401 si absente ou expirée)
        $sessionId = $this->verifierSession($session);
        if ($sessionId === null) {
            return $this->json(['erreur' => 'Non authentifié ou session expirée'], 401);
        }

        // Garde-fou anti-IDOR : interdit de poster au nom d'un autre élève
        if ($id !== $sessionId) {
            return $this->json(['erreur' => 'Accès interdit : identifiant non autorisé'], 403);
        }

        // Lecture sécurisée du corps JSON
        try {
            $data = $request->toArray();
        } catch (\Throwable) {
            return $this->json(['erreur' => 'JSON invalide'], 400);
        }

        $contenu = trim((string) ($data['contenu'] ?? ''));
        if ($contenu === '') {
            return $this->json(['erreur' => 'Le message est vide'], 400);
        }

        // Récupération de la classe réelle de l'élève connecté
        $idClasse = $conn->fetchOne(
            sprintf('SELECT id_classe FROM `%s`.`utilisateur` WHERE identifiant = :id', self::NOM_BASE_ATTENDUE),
            ['id' => $sessionId]
        );
        if ($idClasse === false || $idClasse === null) {
            return $this->json(['erreur' => 'Utilisateur introuvable ou sans classe associée'], 404);
        }

        // Insertion forcée avec l'identifiant et la classe de la session active
        $conn->executeStatement(
            sprintf(
                'INSERT INTO `%s`.`Message` (contenu, date_envoi, id_classe, identifiant)
                 VALUES (:contenu, NOW(), :id_classe, :identifiant)',
                self::NOM_BASE_ATTENDUE
            ),
            [
                'contenu' => $contenu,
                'id_classe' => $idClasse,
                'identifiant' => $sessionId,
            ]
        );

        return $this->json([
            'succes' => true,
            'message' => 'Message ajouté avec succès.',
        ], Response::HTTP_CREATED);
    }

    /**
     * Contrôle la session et rafraîchit l'horodatage d'activité.
     */
    private function verifierSession(SessionInterface $session): ?string
    {
        $identifiant = trim((string) $session->get('identifiant', ''));
        $activite = (int) $session->get('activite', 0);

        if ($identifiant === '' || (time() - $activite) >= self::DELAI_INACTIVITE_SECONDES) {
            $session->clear();
            $session->invalidate();

            return null;
        }

        $session->set('activite', time());

        return $identifiant;
    }
}