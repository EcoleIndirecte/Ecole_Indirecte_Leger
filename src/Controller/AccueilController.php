<?php

/**
 * Fichier : AccueilController.php
 * Auteur : ROBBE Maxime
 * Version : 1.5
 * Description : Contrôleur de la page d'accueil (/accueil) protégé par session active
 *               et expiration d'inactivité (1800s), avec génération des liens vers
 *               l'emploi du temps, les messages et les notes.
 * Note de survie : le bouton Accueil ramène ici, pas dans le triangle des Bermudes.
 */

namespace App\Controller;

use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Attribute\Route;

final class AccueilController extends AbstractController
{
    // Base de données attendue pour les requêtes explicites (cohérente avec phpMyAdmin)
    private const NOM_BASE_ATTENDUE = 'Ecole_Indirecte';

    // Délai maximal d'inactivité avant fermeture automatique de la session (30 minutes)
    private const DELAI_INACTIVITE_SECONDES = 1800;

    /**
     * Affiche le tableau de bord d'accueil de l'élève connecté.
     * Route : /accueil
     */
    #[Route('/accueil', name: 'app_accueil', methods: ['GET'])]
    public function index(Connection $connection, SessionInterface $session): Response
    {
        // Vérifie que la session existe et n'a pas expiré (évite les accès orphelins)
        $identifiantSession = $this->exigerSessionActive($session);
        if ($identifiantSession === null) {
            $this->addFlash('info', 'Veuillez vous connecter pour accéder à l’accueil.');

            return $this->redirectToRoute('app_authentification');
        }

        // Récupère les infos d'affichage de l'élève connecté via une requête préparée
        $sql = sprintf(
            'SELECT identifiant, nom, prenom, role, id_classe FROM `%s`.`utilisateur` WHERE identifiant = ?',
            self::NOM_BASE_ATTENDUE
        );
        $utilisateur = $connection->fetchAssociative($sql, [$identifiantSession]) ?: [
            'identifiant' => $identifiantSession,
            'nom' => '',
            'prenom' => '',
            'role' => (string) $session->get('role', 'eleve'),
            'id_classe' => null,
        ];

        // Construit les URLs uniquement avec l'identifiant de session (pas de paramètre externe)
        $urls = [
            'edt' => $this->generateUrl('app_emploie_index', ['id' => $identifiantSession]),
            'message' => $this->generateUrl('app_affich_message', ['id' => $identifiantSession]),
            'notes' => $this->generateUrl('app_utilisateurs_index', ['id' => $identifiantSession]),
        ];

        // Rend la vue d'accueil avec les données utilisateur et les liens sécurisés
        return $this->render('accueil/index.html.twig', [
            'utilisateur' => $utilisateur,
            'urls' => $urls,
        ]);
    }

    /**
     * Contrôle la validité de la session et rafraîchit le compteur d'activité.
     */
    private function exigerSessionActive(SessionInterface $session): ?string
    {
        $identifiant = trim((string) $session->get('identifiant', ''));
        $derniereActivite = (int) $session->get('activite', 0);

        // Si pas d'identifiant ou inactivité >= 1800s, on purge et on invalide la session
        if ($identifiant === '' || (time() - $derniereActivite) >= self::DELAI_INACTIVITE_SECONDES) {
            $session->clear();
            $session->invalidate();

            return null;
        }

        // Met à jour l'horodatage de dernière activité pour glisser le délai d'expiration
        $session->set('activite', time());

        return $identifiant;
    }
}