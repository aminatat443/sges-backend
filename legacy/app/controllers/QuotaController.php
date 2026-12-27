<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\AuditService;
use App\Services\PortailRdvService;
use App\Services\QuotaConsultationService;

/**
 * Gestion des quotas de consultations (back-office). Reserve aux administrateurs (permission du module
 * services) : configuration du nombre de consultations reservables en ligne et reservees au guichet,
 * par service. Portee sur l'etablissement du portail (celui qui propose les consultations en ligne).
 */
final class QuotaController extends Controller
{
    private const ETABLISSEMENT = PortailRdvService::ETABLISSEMENT_PORTAIL;

    public function index(): void
    {
        $this->requirePermission('services', 'view');
        QuotaConsultationService::assurerServicesPortail(self::ETABLISSEMENT);

        $this->view('quotas/index', [
            'titre' => 'Quotas de consultations',
            'quotas' => QuotaConsultationService::listerPourEtablissement(self::ETABLISSEMENT),
            'enregistre' => ($_GET['ok'] ?? '') === '1',
        ]);
    }

    public function enregistrer(): void
    {
        $this->requirePermission('services', 'update');

        if (!csrf_verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            $this->view('errors/403');

            return;
        }

        $lignes = $_POST['quota'] ?? [];
        $modifies = 0;
        if (is_array($lignes)) {
            foreach ($lignes as $id => $valeurs) {
                QuotaConsultationService::mettreAJour(
                    (int) $id,
                    self::ETABLISSEMENT,
                    (int) ($valeurs['en_ligne'] ?? 0),
                    (int) ($valeurs['sur_place'] ?? 0)
                );
                $modifies++;
            }
        }

        AuditService::enregistrer('services', 'quotas_maj', "Mise a jour des quotas de consultations ({$modifies} service(s))");
        $this->redirect('/quotas?ok=1');
    }
}
