<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Notification;

final class NotificationController extends Controller
{
    public function index(): void
    {
        $this->requireAuth();

        $utilisateurId = (int) $_SESSION['utilisateur_id'];

        // Consulter la page revient a lire les notifications : on capture d'abord leur etat (pour
        // mettre en avant les nouvelles sur cette visite), puis on les marque toutes lues afin que le
        // compteur de la cloche retombe a zero et qu'elles apparaissent lues aux visites suivantes.
        $notifications = Notification::listerPourUtilisateur($utilisateurId);
        Notification::marquerToutLu($utilisateurId);

        $this->view('notifications/index', [
            'titre' => 'Mes notifications',
            'notifications' => $notifications,
        ]);
    }

    /**
     * Compteur des notifications non lues (JSON) : permet au dashboard du personnel de detecter en
     * temps reel l'arrivee d'une notification (ex. un rendez-vous pris en ligne) et d'emettre un signal
     * sonore. Realm personnel uniquement.
     */
    public function compteur(): void
    {
        $this->requireAuth();
        header('Content-Type: application/json; charset=utf-8');

        echo json_encode(['nonLues' => Notification::compterNonLues((int) $_SESSION['utilisateur_id'])]);
    }

    public function lire(int $id): void
    {
        $this->requireAuth();

        if (!csrf_verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            $this->view('errors/403');

            return;
        }

        Notification::marquerLue($id, (int) $_SESSION['utilisateur_id']);

        // Redirection vers la page de detail liee a la notification, si fournie (liens internes seulement).
        $lien = (string) ($_POST['lien'] ?? '');
        if ($lien !== '' && $lien[0] === '/' && !str_starts_with($lien, '//')) {
            $this->redirect($lien);
        }
        $this->redirect('/notifications');
    }

    /**
     * "Tout marquer comme lu" depuis le panneau flottant de la navbar : retour a la page
     * d'origine (chemin interne uniquement, jamais une URL externe soumise par le client).
     */
    public function toutLire(): void
    {
        $this->requireAuth();

        if (!csrf_verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            $this->view('errors/403');

            return;
        }

        Notification::marquerToutLu((int) $_SESSION['utilisateur_id']);

        $retour = (string) ($_POST['retour'] ?? '/');
        $retourSur = (str_starts_with($retour, '/') && !str_starts_with($retour, '//')) ? $retour : '/';
        $this->redirect($retourSur);
    }
}
