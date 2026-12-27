<?php

declare(strict_types=1);

/**
 * Tache planifiee : genere et envoie les rappels du portail patient (rendez-vous, consultations et
 * examens a venir) pour TOUS les comptes patients actifs, par notification interne et par e-mail.
 *
 * A executer une fois par jour (Planificateur de taches Windows / cron) :
 *   php backend/legacy/bin/envoyer_rappels_patients.php
 *
 * Idempotent : chaque evenement ne genere qu'un seul rappel (dedoublonnage), donc relancer la tache
 * plusieurs fois par jour est sans effet indesirable.
 */

require_once dirname(__DIR__, 2) . '/config/bootstrap.php';

use App\Services\PortailRappelService;

$debut = microtime(true);
$crees = PortailRappelService::genererPourTous();
$duree = round((microtime(true) - $debut) * 1000);

echo date('Y-m-d H:i:s') . " - Rappels patients generes : {$crees} (en {$duree} ms)." . PHP_EOL;
