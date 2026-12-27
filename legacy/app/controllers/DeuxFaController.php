<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Utilisateur;
use App\Services\AuthService;
use App\Services\EncryptionService;
use App\Services\TotpService;
use OTPHP\TOTP;

final class DeuxFaController extends Controller
{
    public function configurerForm(): void
    {
        $utilisateur = $this->utilisateurEnCoursDeConfiguration();

        if ($utilisateur === null) {
            $this->redirect('/connexion');

            return;
        }

        if (empty($_SESSION['setup_2fa_secret'])) {
            $totp = TotpService::genererSecret($utilisateur['email']);
            $_SESSION['setup_2fa_secret'] = $totp->getSecret();
        } else {
            $totp = TOTP::createFromSecret($_SESSION['setup_2fa_secret']);
            $totp->setLabel($utilisateur['email']);
            $totp->setIssuer('SGES');
        }

        $this->view('auth/configurer-2fa', [
            'titre' => 'Configurer la double authentification - SGES',
            'secret' => $totp->getSecret(),
            'uriProvisionnement' => $totp->getProvisioningUri(),
            'erreur' => null,
            'obligatoire' => AuthService::roleExigeDeux2fa($utilisateur['role_nom']),
        ]);
    }

    public function activer(): void
    {
        if (!csrf_verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            $this->view('errors/403');

            return;
        }

        $utilisateur = $this->utilisateurEnCoursDeConfiguration();

        if ($utilisateur === null) {
            $this->redirect('/connexion');

            return;
        }

        $secret = $_SESSION['setup_2fa_secret'] ?? null;
        $code = trim($_POST['code'] ?? '');

        if ($secret === null || !TotpService::verifier($secret, $code)) {
            // Meme parametrage que configurerForm() : sans label/emetteur,
            // getProvisioningUri() leve une InvalidLabelException (500 reel constate
            // le 13/07/2026 sur un code invalide en configuration Super Admin).
            $totp = TOTP::createFromSecret($secret ?? TotpService::genererSecret($utilisateur['email'])->getSecret());
            $totp->setLabel($utilisateur['email']);
            $totp->setIssuer('SGES');

            $this->view('auth/configurer-2fa', [
                'titre' => 'Configurer la double authentification - SGES',
                'secret' => $secret,
                'uriProvisionnement' => $secret !== null ? $totp->getProvisioningUri() : '',
                'erreur' => 'Code invalide. Reessayez.',
                'obligatoire' => AuthService::roleExigeDeux2fa($utilisateur['role_nom']),
            ]);

            return;
        }

        $secretChiffre = EncryptionService::encrypt($secret);
        Utilisateur::update2fa((int) $utilisateur['id'], $secretChiffre, true);
        unset($_SESSION['setup_2fa_secret']);

        // Cas ou le 2FA etait obligatoire et pas encore configure : la session n'a pas
        // encore ete pleinement ouverte (voir AuthController::ouvrirSessionEtRediriger).
        if (!empty($_SESSION['pending_2fa_setup_utilisateur_id'])) {
            $seSouvenirDeMoi = !empty($_SESSION['pending_2fa_setup_se_souvenir']);
            unset($_SESSION['pending_2fa_setup_utilisateur_id'], $_SESSION['pending_2fa_setup_se_souvenir']);

            AuthService::etablirSession($utilisateur, $seSouvenirDeMoi);
        }

        $this->redirect('/');
    }

    /**
     * L'utilisateur qui configure son 2FA peut soit etre deja pleinement connecte
     * (activation volontaire, non obligatoire pour son role), soit en attente de
     * configuration obligatoire avant l'ouverture complete de sa session.
     */
    private function utilisateurEnCoursDeConfiguration(): ?array
    {
        if (!empty($_SESSION['utilisateur_id'])) {
            return Utilisateur::findById((int) $_SESSION['utilisateur_id']);
        }

        if (!empty($_SESSION['pending_2fa_setup_utilisateur_id'])) {
            return Utilisateur::findById((int) $_SESSION['pending_2fa_setup_utilisateur_id']);
        }

        return null;
    }
}
