<?php

/**
 * Fichier : AuthentificationController.php
 * Auteur : ROBBE Maxime
 * Version : 1.11
 * Description : Contrôleur d'authentification (SHA-512), route profil protégée
 *               contre l'IDOR et déconnexion propre.
 * Note de survie : le SHA-512 vérifie l'intégrité, pas la pause café — si tu tapes 1235, ça bloque.
 */

namespace App\Controller;

use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Attribute\Route;

final class AuthentificationController extends AbstractController
{
    private const NOM_BASE_ATTENDUE = 'Ecole_Indirecte';
    private const ROUTE_APRES_CONNEXION = 'app_accueil';
    private const DELAI_INACTIVITE_SECONDES = 1800;

    /**
     * Affiche le formulaire (GET) et vérifie l'authentification (POST).
     * Route : /authentification
     */
    #[Route('/authentification', name: 'app_authentification', methods: ['GET', 'POST'])]
    public function index(Request $request, Connection $connection, SessionInterface $session): Response {
        // Si une session active non expirée existe déjà en GET, on évite de réafficher le login
        if ($session->has('identifiant') && !$request->isMethod('POST')) {
            $activite = (int) $session->get('activite', 0);
            if ((time() - $activite) < self::DELAI_INACTIVITE_SECONDES) {
                return $this->redirectToRoute(self::ROUTE_APRES_CONNEXION);
            }
            // Session expirée : nettoyage complet avant de laisser l'utilisateur se reconnecter
            $session->clear();
            $session->invalidate();
        }

        $erreur = null;
        $dernierIdentifiant = '';

        if ($request->isMethod('POST')) {
            // Décode un éventuel corps JSON si la requête vient d'un client fetch/API
            $donneesJson = [];
            if (str_contains((string) $request->headers->get('Content-Type'), 'application/json')) {
                $decode = json_decode((string) $request->getContent(), true);
                if (is_array($decode)) {
                    $donneesJson = $decode;
                }
            }

            // Récupère l'identifiant et le mot de passe depuis le formulaire classique ou le JSON
            $id = trim((string) ($request->request->get('identifiant') ?? $donneesJson['identifiant'] ?? ''));
            $mdp = (string) ($request->request->get('motDePasse') ?? $donneesJson['motDePasse'] ?? '');
            $dernierIdentifiant = $id;

            // Validation minimale des champs (évite les entrées vides ou surdimensionnées)
            if ($id === '' || $mdp === '' || strlen($mdp) > 4096) {
                $erreur = 'Veuillez renseigner un identifiant et un mot de passe valides.';
            } else {
                // Lecture de l'utilisateur en base avec requête paramétrée (anti-SQLi)
                $sql = sprintf(
                    'SELECT identifiant, nom, prenom, mot_de_passe, role, id_classe FROM `%s`.`utilisateur` WHERE identifiant = ?',
                    self::NOM_BASE_ATTENDUE
                );
                $eleve = $connection->fetchAssociative($sql, [$id]);

                // Contrôle du rôle autorisé pour cet espace élève
                $rolesAutorises = ['eleve', 'élève', 'etudiant', 'étudiant'];
                $estAutorise = $eleve && in_array(mb_strtolower(trim((string) $eleve['role']), 'UTF-8'), $rolesAutorises, true);

                // Calcule le SHA-512 du mot de passe saisi et vérifie le format hexadécimal (128 chars)
                $hashSaisi = hash('sha512', $mdp);
                $hashStocke = strtolower(trim((string) ($eleve['mot_de_passe'] ?? '')));
                $motDePasseValide = $eleve
                    && $hashStocke !== ''
                    && strlen($hashStocke) === 128
                    && ctype_xdigit($hashStocke)
                    && hash_equals($hashStocke, $hashSaisi);

                // Messages d'erreur explicites pour le diagnostic en TP
                if (!$eleve) {
                    $erreur = 'Identifiant inconnu dans Ecole_Indirecte.utilisateur.';
                } elseif (!$estAutorise) {
                    $erreur = 'Rôle non autorisé pour cet espace.';
                } elseif (!$motDePasseValide) {
                    $erreur = 'Mot de passe incorrect.';
                } else {
                    // Régénère l'ID de session pour limiter les risques de fixation de session
                    $session->migrate(true);
                    $session->set('identifiant', $eleve['identifiant']);
                    $session->set('role', mb_strtolower(trim((string) $eleve['role']), 'UTF-8'));
                    $session->set('activite', time());

                    $urlCible = $this->generateUrl(self::ROUTE_APRES_CONNEXION);

                    // Réponse JSON si le formulaire a été intercepté en AJAX / fetch
                    if ($request->isXmlHttpRequest() || str_contains((string) $request->headers->get('Accept'), 'application/json')) {
                        return new JsonResponse([
                            'success' => true,
                            'identifiant' => $eleve['identifiant'],
                            'redirectUrl' => $urlCible,
                        ]);
                    }

                    // Redirection classique avec message flash de confirmation
                    $this->addFlash('success', 'Connexion réussie ! Bienvenue ' . $eleve['identifiant'] . '.');

                    return $this->redirectToRoute(self::ROUTE_APRES_CONNEXION);
                }
            }

            // Retour JSON en 401 si la requête attend du JSON
            if ($erreur !== null && ($request->isXmlHttpRequest() || str_contains((string) $request->headers->get('Accept'), 'application/json'))) {
                return new JsonResponse([
                    'success' => false,
                    'error' => $erreur,
                ], Response::HTTP_UNAUTHORIZED);
            }
        }

        return $this->render('authentification/index.html.twig', [
            'controller_name' => 'AuthentificationController',
            'erreur' => $erreur,
            'dernier_identifiant' => $dernierIdentifiant,
        ]);
    }

    /**
     * Affiche le profil de l'élève connecté (toujours basé sur la session, jamais sur un ID d'URL).
     * Route : /espace-eleve
     */
    #[Route('/espace-eleve', name: 'app_espace_eleve', methods: ['GET'])]
    public function espaceEleve(Connection $connection, SessionInterface $session): Response
    {
        $identifiantSession = trim((string) $session->get('identifiant', ''));
        $activite = (int) $session->get('activite', 0);

        // Garde-fou session + expiration d'inactivité
        if ($identifiantSession === '' || (time() - $activite) >= self::DELAI_INACTIVITE_SECONDES) {
            $session->clear();
            $session->invalidate();
            $this->addFlash('info', 'Connecte-toi pour accéder à ton espace élève.');

            return $this->redirectToRoute('app_authentification');
        }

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

        $session->set('activite', time());

        return $this->render('authentification/espace_eleve.html.twig', [
            'utilisateur' => $utilisateur,
        ]);
    }

    /**
     * Ferme proprement la session utilisateur et renvoie vers la connexion.
     * Route : /deconnexion
     */
    #[Route('/deconnexion', name: 'app_deconnexion', methods: ['POST', 'GET'])]
    public function deconnexion(SessionInterface $session): Response
    {
        $session->clear();
        $session->invalidate();

        $this->addFlash('info', 'Vous avez été déconnecté.');

        return $this->redirectToRoute('app_authentification');
    }
}