<?php
$statutsRdv = [
    'en_attente' => ['En attente', 'sges-badge-warning'],
    'confirme' => ['Confirme', 'sges-badge-success'],
    'reporte' => ['Reporte', 'sges-badge-warning'],
    'arrive' => ['Arrive', 'sges-badge-info'],
    'en_consultation' => ['En consultation', 'sges-badge-info'],
    'annule' => ['Annule', 'sges-badge-danger'],
    'termine' => ['Termine', 'sges-badge-neutral'],
];
$prioritesSalle = [
    'normale' => ['Normale', 'sges-badge-neutral'],
    'urgente' => ['Urgente', 'sges-badge-warning'],
    'tres_urgente' => ['Tres urgente', 'sges-badge-danger'],
];
$types = [
    'consultation_generale' => 'Consultation generale',
    'consultation_specialisee' => 'Consultation specialisee',
    'teleconsultation' => 'Teleconsultation',
    'vaccination' => 'Vaccination',
    'controle' => 'Controle',
    'administratif' => 'Administratif',
    'urgence' => 'Urgence',
    'visite_domicile' => 'Visite a domicile',
];
[$libelleStatut, $classeStatut] = $statutsRdv[$rdv['statut']] ?? [ucfirst(str_replace('_', ' ', $rdv['statut'])), 'sges-badge-neutral'];
?>
<a href="<?= e(url('/patients/' . $rdv['patient_id'] . '/rendez-vous')) ?>" class="sges-lien-retour"><?= sges_icone('retour', 15) ?>Rendez-vous du patient</a>

<div class="sges-page-entete">
  <div>
    <div class="d-flex align-items-center gap-2 flex-wrap">
      <h1><?= e($titre) ?></h1>
      <span class="sges-badge <?= e($classeStatut) ?>"><?= e($libelleStatut) ?></span>
    </div>
    <div class="sges-entete-fiche">
      <div class="meta">
        <span><?= e(date('d/m/Y', strtotime($rdv['date_rdv']))) ?></span>
        <span class="point" aria-hidden="true"></span>
        <span><?= e(substr($rdv['heure_rdv'], 0, 5)) ?> (<?= e((string) $rdv['duree_minutes']) ?> min)</span>
        <span class="point" aria-hidden="true"></span>
        <span><?= e($types[$rdv['type_rendez_vous']] ?? $rdv['type_rendez_vous']) ?></span>
      </div>
    </div>
  </div>
  <div class="actions">
    <?php if ($modifiable): ?>
      <a href="<?= e(url('/rendez-vous/' . $rdv['id'] . '/modifier')) ?>" class="sges-btn sges-btn-secondary"><?= sges_icone('crayon', 16) ?>Modifier</a>
    <?php endif; ?>
    <?php if ($reportable): ?>
      <a href="<?= e(url('/rendez-vous/' . $rdv['id'] . '/reporter')) ?>" class="sges-btn sges-btn-secondary"><?= sges_icone('calendrier', 16) ?>Reporter</a>
    <?php endif; ?>
    <?php if ($rappelable): ?>
      <button type="button" class="sges-btn sges-btn-secondary" data-bs-toggle="modal" data-bs-target="#modal-confirmation"
              data-action="<?= e(url('/rendez-vous/' . $rdv['id'] . '/rappel')) ?>"
              data-message="Envoyer un rappel par email a ce patient ?">
        <?= sges_icone('envoyer', 16) ?>Envoyer un rappel
      </button>
    <?php endif; ?>
    <?php if ($reorganisable): ?>
      <a href="<?= e(url('/rendez-vous/' . $rdv['id'] . '/reorganiser-priorite')) ?>" class="sges-btn sges-btn-secondary">Reorganiser la priorite</a>
    <?php endif; ?>
    <?php if ($annulable): ?>
      <a href="<?= e(url('/rendez-vous/' . $rdv['id'] . '/annuler')) ?>" class="sges-btn sges-btn-danger">Annuler</a>
    <?php endif; ?>
    <?php if ($confirmable): ?>
      <button type="button" class="sges-btn sges-btn-primary" data-bs-toggle="modal" data-bs-target="#modal-confirmation"
              data-action="<?= e(url('/rendez-vous/' . $rdv['id'] . '/confirmer')) ?>"
              data-message="Confirmer la presence du patient a ce rendez-vous ?">
        <?= sges_icone('coche', 16) ?>Confirmer
      </button>
    <?php endif; ?>
    <?php if ($checkinable): ?>
      <button type="button" class="sges-btn sges-btn-primary" data-bs-toggle="modal" data-bs-target="#modal-confirmation"
              data-action="<?= e(url('/rendez-vous/' . $rdv['id'] . '/checkin')) ?>"
              data-message="Enregistrer l'arrivee du patient ? Il sera ajoute a la salle d'attente et l'heure d'arrivee sera horodatee automatiquement.">
        <?= sges_icone('coche', 16) ?>Check-in
      </button>
    <?php endif; ?>
    <?php if ($appelable): ?>
      <button type="button" class="sges-btn sges-btn-primary" data-bs-toggle="modal" data-bs-target="#modal-confirmation"
              data-action="<?= e(url('/rendez-vous/' . $rdv['id'] . '/appeler')) ?>"
              data-message="Appeler ce patient en consultation ? L'heure d'appel sera horodatee et servira de base au calcul de la duree de consultation.">
        <?= sges_icone('cloche', 16) ?>Appeler le patient
      </button>
    <?php endif; ?>
    <?php if ($cloturable): ?>
      <button type="button" class="sges-btn sges-btn-primary" data-bs-toggle="modal" data-bs-target="#modal-confirmation"
              data-action="<?= e(url('/rendez-vous/' . $rdv['id'] . '/checkout')) ?>"
              data-message="Clore ce rendez-vous (check-out) ? Cette action est definitive : le rendez-vous passera au statut Termine.">
        <?= sges_icone('coche', 16) ?>Check-out
      </button>
    <?php endif; ?>
    <?php if ($consultationExistante !== null): ?>
      <a href="<?= e(url('/consultations/' . $consultationExistante['id'])) ?>" class="sges-btn sges-btn-secondary"><?= sges_icone('stethoscope', 16) ?>Ouvrir la consultation</a>
    <?php elseif ($peutDemarrerConsultation): ?>
      <a href="<?= e(url('/patients/' . $rdv['patient_id'] . '/consultations/creer?rdv=' . $rdv['id'])) ?>" class="sges-btn sges-btn-primary"><?= sges_icone('stethoscope', 16) ?>Demarrer la consultation</a>
    <?php endif; ?>
  </div>
</div>

<div class="sges-card mb-4">
  <div class="sges-card-header">Details du rendez-vous</div>
  <div class="sges-card-body">
    <div class="sges-fiche mb-4">
      <div>
        <div class="libelle">Patient</div>
        <div class="valeur"><?= e($rdv['patient_prenom'] . ' ' . $rdv['patient_nom']) ?> (<?= e($rdv['numero_patient'] ?? '-') ?>)</div>
      </div>
      <div>
        <div class="libelle">Professionnel</div>
        <div class="valeur"><?= e($rdv['professionnel_nom']) ?></div>
      </div>
      <div>
        <div class="libelle">Salle</div>
        <div class="valeur <?= empty($rdv['salle_nom']) ? 'vide' : '' ?>"><?= e($rdv['salle_nom'] ?? 'Aucune') ?></div>
      </div>
      <div>
        <div class="libelle">Type</div>
        <div class="valeur">
          <?= e($types[$rdv['type_rendez_vous']] ?? $rdv['type_rendez_vous']) ?>
          <?php if ($rdv['serie_id'] !== null): ?>
            <span class="sges-badge sges-badge-neutral">Serie #<?= e((string) $rdv['serie_id']) ?></span>
          <?php endif; ?>
        </div>
      </div>
      <?php if ($rdv['type_rendez_vous'] === 'visite_domicile'): ?>
        <div>
          <div class="libelle">Adresse de la visite</div>
          <div class="valeur <?= empty($rdv['adresse_visite']) ? 'vide' : '' ?>"><?= e($rdv['adresse_visite'] ?? '-') ?></div>
        </div>
        <div>
          <div class="libelle">Instructions d'acces</div>
          <div class="valeur <?= empty($rdv['instructions_acces']) ? 'vide' : '' ?>"><?= e($rdv['instructions_acces'] ?? '-') ?></div>
        </div>
      <?php endif; ?>
    </div>

    <div class="sges-fiche" style="grid-template-columns: 1fr;">
      <div>
        <div class="libelle">Motif</div>
        <div class="valeur"><?= nl2br(e($rdv['motif'])) ?></div>
      </div>
      <?php if (!empty($rdv['observations'])): ?>
        <div>
          <div class="libelle">Observations</div>
          <div class="valeur"><?= nl2br(e($rdv['observations'])) ?></div>
        </div>
      <?php endif; ?>
    </div>

    <?php if ($rdv['heure_arrivee'] !== null): ?>
      <hr class="my-4" style="border-color: var(--sges-border); opacity: 1;">
      <div class="sges-fiche">
        <div>
          <div class="libelle">Arrivee (check-in)</div>
          <div class="valeur"><?= e($rdv['heure_arrivee']) ?></div>
        </div>
        <div>
          <div class="libelle">Priorite salle d'attente</div>
          <div class="valeur">
            <?php if ($rdv['priorite_salle_attente'] !== null): ?>
              <?php [$libellePriorite, $classePriorite] = $prioritesSalle[$rdv['priorite_salle_attente']] ?? [ucfirst(str_replace('_', ' ', $rdv['priorite_salle_attente'])), 'sges-badge-neutral']; ?>
              <span class="sges-badge <?= e($classePriorite) ?>"><?= e($libellePriorite) ?></span>
            <?php else: ?>
              -
            <?php endif; ?>
          </div>
        </div>
        <div>
          <div class="libelle">Appel (debut de consultation)</div>
          <div class="valeur <?= $rdv['heure_appel'] === null ? 'vide' : '' ?>"><?= e($rdv['heure_appel'] ?? '-') ?></div>
        </div>
        <div>
          <div class="libelle">Cloture (check-out)</div>
          <div class="valeur <?= $rdv['heure_cloture'] === null ? 'vide' : '' ?>"><?= e($rdv['heure_cloture'] ?? '-') ?></div>
        </div>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php if ($historique !== []): ?>
  <div class="sges-card mb-4">
    <div class="sges-card-header">Historique des confirmations, reports et annulations</div>
    <div class="table-responsive">
      <table class="sges-table table-hover">
        <thead>
          <tr>
            <th>Date</th>
            <th>Evenement</th>
            <th>Details</th>
            <th>Motif</th>
            <th>Auteur</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($historique as $evenement): ?>
            <tr>
              <td><?= e($evenement['created_at']) ?></td>
              <td><?= e(ucfirst($evenement['type_evenement'])) ?></td>
              <td>
                <?php if ($evenement['type_evenement'] === 'report' && $evenement['ancienne_date_rdv'] !== null): ?>
                  Ancien creneau : <?= e($evenement['ancienne_date_rdv']) ?> a <?= e(substr($evenement['ancienne_heure_rdv'], 0, 5)) ?>
                <?php elseif ($evenement['ancien_statut'] !== null && $evenement['nouveau_statut'] !== null): ?>
                  <?= e(ucfirst(str_replace('_', ' ', $evenement['ancien_statut']))) ?> → <?= e(ucfirst(str_replace('_', ' ', $evenement['nouveau_statut']))) ?>
                <?php else: ?>
                  -
                <?php endif; ?>
              </td>
              <td>
                <?= $evenement['motif_categorie'] !== null ? e(ucfirst(str_replace('_', ' ', $evenement['motif_categorie']))) : '-' ?>
                <?php if (!empty($evenement['commentaire'])): ?>
                  <div class="text-secondary text-small"><?= e($evenement['commentaire']) ?></div>
                <?php endif; ?>
              </td>
              <td><?= e($evenement['utilisateur_prenom'] . ' ' . $evenement['utilisateur_nom']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<?php if ($rappels !== []): ?>
  <div class="sges-card">
    <div class="sges-card-header">Rappels envoyes</div>
    <div class="table-responsive">
      <table class="sges-table table-hover">
        <thead>
          <tr>
            <th>Date d'envoi</th>
            <th>Canal</th>
            <th>Statut</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rappels as $rappel): ?>
            <tr>
              <td><?= e($rappel['date_envoi']) ?></td>
              <td><?= e(ucfirst($rappel['canal'])) ?></td>
              <td><span class="sges-badge <?= $rappel['statut_envoi'] === 'envoye' ? 'sges-badge-success' : 'sges-badge-danger' ?>"><?= e(ucfirst($rappel['statut_envoi'])) ?></span></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<?php include __DIR__ . '/../components/confirmation-modal.php'; ?>
