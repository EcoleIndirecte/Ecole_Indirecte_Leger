<?php

/**
 * Fichier : EmploieDuTempsController.php
 * Auteur : ROBBE Maxime
 * Version : 1.3
 * Description : Contrôleur de l'emploi du temps et des rendez-vous personnels,
 *               protégé contre l'IDOR, avec transmission des URLs de navigation
 *               et de déconnexion vers la vue Twig.
 * Note de survie : un EDT sans lien vers Profil ni bouton Déconnexion, c'est un aller simple sans freins.
 */

namespace App\Controller;

use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Attribute\Route;

final class EmploieDuTempsController extends AbstractController
{
    // Durée maximale d'inactivité avant expiration de la session (30 min)
    private const DELAI_INACTIVITE_SECONDES = 1800;

    /**
     * Ajoute un rendez-vous personnel pour l'élève connecté.
     * Route : /emploie/ajout_perso
     */
    #[Route('/emploie/ajout_perso', name: 'app_ajout_rdv', methods: ['POST'], priority: 10)]
    public function ajoutRdv(Request $request, Connection $conn, SessionInterface$session): JsonResponse
    {
        // Vérifie que l'appelant possède une session active (401 sinon)
        $sessionId = $this->verifierSessionJson($session);
        if ($sessionId === null) {
            return $this->json(['erreur' => 'Non authentifié ou session expirée'], 401);
        }

        // Lecture sécurisée du corps JSON
        try {
            $data =$request->toArray();
        } catch (\Throwable) {
            return $this->json(['erreur' => 'JSON invalide'], 400);
        }

        // Protection IDOR : interdit d'injecter un rendez-vous au nom d'un autre utilisateur
        $identifiantFourni = trim((string) ($data['identifiant'] ?? $request->query->get('id', '')));
        if ($identifiantFourni !== '' && $identifiantFourni !==$sessionId) {
            return $this->json(['erreur' => 'Accès interdit : identifiant non autorisé'], 403);
        }

        // Extraction et normalisation des champs du rendez-vous
        $titre = trim((string) ($data['titre'] ?? ''));
        $jour = ucfirst(mb_strtolower(trim((string) ($data['jour'] ?? ''))));
        $heureDebut = trim((string) ($data['heure_debut'] ?? ''));
        $heureFin = trim((string) ($data['heure_fin'] ?? ''));
        $lieu = trim((string) ($data['lieu'] ?? ''));

        if ($titre === '' || $jour === '' || $heureDebut === '' || $heureFin === '') {            return $this->json([
                'erreur' => 'Titre, jour, heure de début et heure de fin sont requis',
            ], 400);
        }

        // Liste blanche des jours acceptés
        $joursValides = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche'];
        if (!in_array($jour,$joursValides, true)) {
            return $this->json(['erreur' => 'Jour invalide'], 400);
        }

        // Validation stricte du format horaire (HH:MM ou HH:MM:SS) et cohérence début < fin
        $regexHeure = '/^([01]\d\vert{}2[0-3]):[0-5]\d(:[0-5]\d)?$/';
        if (!preg_match($regexHeure,$heureDebut) || !preg_match($regexHeure,$heureFin)) {
            return $this->json(['erreur' => 'Format d’heure invalide (attendu : HH:MM)'], 400);
        }

        $debutNorm = substr($heureDebut, 0, 5) . ':00';
        $finNorm = substr($heureFin, 0, 5) . ':00';
        if ($debutNorm >=$finNorm) {
            return $this->json(['erreur' => 'L’heure de fin doit être après l’heure de début'], 400);
        }

        // Vérifie que le compte de session existe bien en base
        $existe =$conn->fetchOne(
            'SELECT 1 FROM utilisateur WHERE identifiant = :id',
            ['id' => $sessionId]
        );
        if (!$existe) {
            return $this->json(['erreur' => 'Utilisateur introuvable'], 404);
        }

        // Insertion forcée sur $sessionId (jamais sur l'identifiant envoyé par le client)
        $conn->executeStatement(
            'INSERT INTO Rendez_vous_perso (titre, jour, heure_debut, heure_fin, lieu, identifiant)
             VALUES (:titre, :jour, :heure_debut, :heure_fin, :lieu, :identifiant)',
            [
                'titre' => $titre,
                'jour' => $jour,
                'heure_debut' => $debutNorm,
                'heure_fin' => $finNorm,
                'lieu' => $lieu !== '' ?$lieu : null,
                'identifiant' => $sessionId,
            ]
        );

        return $this->json([
            'statut' => 'Rendez-vous ajouté',
            'id_rdv' => (int) $conn->lastInsertId(),
        ], 201);
    }

    /**
     * Affiche l'emploi du temps (cours de classe + rendez-vous perso) de l'élève connecté.
     * Route : /emploie/{id}
     */
    #[Route('/emploie/{id}', name: 'app_emploie_index', requirements: ['id' => '(?!ajout_perso$).+'], methods: ['GET'])]
    public function Emploie_temps(string $id, Connection $conn, SessionInterface$session): Response
    {
        // Vérifie la session active avant toute lecture
        $sessionId = $this->verifierSessionJson($session);
        if ($sessionId === null) {$this->addFlash('info', 'Veuillez vous connecter pour consulter votre emploi du temps.');

            return $this->redirectToRoute('app_authentification');
        }

        // Protection IDOR : bloque l'accès à l'emploi du temps d'un autre élève (403)
        if ($id !==$sessionId) {
            throw $this->createAccessDeniedException('Vous ne pouvez pas consulter l’emploi du temps d’un autre utilisateur.');
        }

        // Union des cours de la classe et des rendez-vous personnels de l'utilisateur connecté
        $sql = "SELECT e.id_emploi_du_temps, e.matiere, e.jour, e.heure_debut, e.heure_fin, e.salle_de_cours, 'cours' AS type
                FROM utilisateur u
                JOIN Classe c ON u.id_classe = c.id_classe
                JOIN Emploi_du_temps e ON e.id_classe = c.id_classe
                WHERE u.identifiant = :id_cours
                UNION ALL
                SELECT r.id_rdv AS id_emploi_du_temps, r.titre AS matiere, r.jour, r.heure_debut, r.heure_fin, COALESCE(r.lieu, 'Perso') AS salle_de_cours, 'perso' AS type
                FROM Rendez_vous_perso r
                WHERE r.identifiant = :id_rdv";

        $resultSet = $conn->executeQuery($sql, [
            'id_cours' => $sessionId,
            'id_rdv' => $sessionId,
        ]);

        $cours =$resultSet->fetchAllAssociative();

        // Centralise les routes pour éviter les liens morts (#) dans Twig
        $urls = [
            'accueil' => $this->generateUrl('app_accueil'),
            'edt' => $this->generateUrl('app_emploie_index', ['id' =>$sessionId]),
            'notes' => $this->generateUrl('app_utilisateurs_index', ['id' =>$sessionId]),
            'message' => $this->generateUrl('app_affich_message', ['id' =>$sessionId]),
            'profil' => $this->generateUrl('app_espace_eleve'),
            'deconnexion' => $this->generateUrl('app_deconnexion'),
        ];

        return $this->render('emploie_du_temps/index.html.twig', [
            'cours' => $cours,
            'user_id' => $sessionId,
            'urls' => $urls,
            'logout_url' => $urls['deconnexion'],
        ]);
    }

    /**
     * Valide la session et met à jour l'activité ; retourne null si expirée ou absente.
     */
    private function verifierSessionJson(SessionInterface $session): ?string
    {
        $identifiant = trim((string)$session->get('identifiant', ''));
        $activite = (int)$session->get('activite', 0);

        if ($identifiant === '' || (time() - $activite) >= self::DELAI_INACTIVITE_SECONDES) {            $session->clear();$session->invalidate();

            return null;
        }

        $session->set('activite', time());

        return $identifiant;
    }
}