<?php

/**
 * Fichier : NoteEleveController.php
 * Auteur : ROBBE Maxime
 * Version : 1.3
 * Description : Contrôleur des notes de l'élève (/notes/{id}) protégé contre l'IDOR
 *               par vérification de session et correspondance stricte d'identifiant.
 */

namespace App\Controller;

use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Attribute\Route;

final class NoteEleveController extends AbstractController
{
    private const NOM_BASE_ATTENDUE = 'Ecole_Indirecte';
    private const DELAI_INACTIVITE_SECONDES = 1800;

    /**
     * Affiche les notes de l'élève connecté dans la vue Twig dédiée.
     * Route : /notes/{id}
     */
    #[Route('/notes/{id}', name: 'app_utilisateurs_index', methods: ['GET'])]
    public function index(string $id, Connection $conn, SessionInterface $session): Response
    {
        // Vérifie la session active et l'expiration d'inactivité
        $sessionId = $this->verifierSession($session);
        if ($sessionId === null) {
            $this->addFlash('info', 'Veuillez vous connecter pour consulter vos notes.');

            return $this->redirectToRoute('app_authentification');
        }

        // Protection IDOR : bloque toute tentative de lecture des notes d'un autre élève (403)
        if ($id !== $sessionId) {
            throw $this->createAccessDeniedException('Vous ne pouvez pas consulter les notes d’un autre utilisateur.');
        }

        // Informations de l'élève connecté
        $eleve = $conn->fetchAssociative(
            sprintf('SELECT identifiant, nom, prenom, id_classe FROM `%s`.`utilisateur` WHERE identifiant = :id', self::NOM_BASE_ATTENDUE),
            ['id' => $sessionId]
        ) ?: [
            'identifiant' => $sessionId,
            'nom' => '',
            'prenom' => '',
            'id_classe' => null,
        ];

        // Requête préparée sur les notes appartenant uniquement à l'élève connecté
        $sql = sprintf(
            'SELECT u.nom, u.prenom, n.valeur, n.coefficient, n.matiere
             FROM `%s`.`utilisateur` u
             INNER JOIN `%s`.`Note` n ON n.identifiant = u.identifiant
             WHERE u.identifiant = :id',
            self::NOM_BASE_ATTENDUE,
            self::NOM_BASE_ATTENDUE
        );

        $notes = $conn->fetchAllAssociative($sql, ['id' => $sessionId]);

        return $this->render('note_eleve/index.html.twig', [
            'notes' => $notes,
            'eleve' => $eleve,
            'user_id' => $sessionId,
            'identifiant_session' => $sessionId,
        ]);
    }

    /**
     * Contrôle la session et rafraîchit le délai d'inactivité.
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