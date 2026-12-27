<?php
$classesStatut = ['planifie' => 'sges-badge-info', 'confirme' => 'sges-badge-success', 'en_cours' => 'sges-badge-warning', 'termine' => 'sges-badge-neutral', 'annule' => 'sges-badge-danger'];
$messagesOk = ['demarree' => 'Operation demarree (en cours).', 'terminee' => 'Operation terminee, compte-rendu enregistre.', 'compte_rendu' => 'Compte-rendu enregistre.', 'statut' => 'Statut de l\'operation mis a jour.'];
$statut = $operation['statut'];
$champTexte = static fn (?string $v): string => $v !== null && $v !== '' ? nl2br(e($v)) : '<span class="text-secondary">Non renseigne</span>';
?>
<div class="container-sges py-4">
  <a href="<?= e(url('/bloc')) ?>" class="sges-lien-retour"><?= sges_icone('retour', 15) ?>Bloc operatoire</a>
  <div class="sges-page-entete">
    <div class="sges-entete-titre">
      <span class="sges-entete-icone turquoise"><?= sges_icone('seringue', 24) ?></span>
      <div>
        <h1><?= e($operation['intervention']) ?></h1>
        <p class="sous-titre"><?= e(date('d/m/Y a H\hi', strtotime($operation['date_prevue']))) ?> · <?= e($operation['patient_prenom'] . ' ' . $operation['patient_nom']) ?> (<?= e($operation['numero_patient'] ?? '-') ?>)</p>
      </div>
    </div>
    <div class="actions">
      <?php if ($peutGerer): ?>
        <div class="dropdown">
          <button type="button" class="sges-btn sges-btn-secondary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
            <span class="sges-badge <?= e($classesStatut[$statut] ?? 'sges-badge-neutral') ?>"><?= e($statuts[$statut] ?? $statut) ?></span>
            &nbsp;Changer le statut
          </button>
          <ul class="dropdown-menu dropdown-menu-end">
            <?php foreach ($statuts as $valeurStatut => $libelleStatut): ?>
              <li>
                <form method="post" action="<?= e(url('/bloc/' . $operation['id'] . '/statut')) ?>" class="m-0">
                  <?= csrf_field() ?>
                  <input type="hidden" name="statut" value="<?= e($valeurStatut) ?>">
                  <button type="submit" class="dropdown-item <?= $statut === $valeurStatut ? 'active' : '' ?>" <?= $statut === $valeurStatut ? 'disabled' : '' ?>>
                    <?= e($libelleStatut) ?>
                  </button>
                </form>
              </li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php else: ?>
        <span class="sges-badge <?= e($classesStatut[$statut] ?? 'sges-badge-neutral') ?>"><?= e($statuts[$statut] ?? $statut) ?></span>
      <?php endif; ?>
    </div>
  </div>

  <?php if (($ok ?? null) !== null && isset($messagesOk[$ok])): ?>
    <div class="sges-alert sges-alert-success"><?= sges_icone('coche', 16) ?> <?= e($messagesOk[$ok]) ?></div>
  <?php endif; ?>
  <?php if (($erreur ?? null) === 'pas_la_votre'): ?>
    <div class="sges-alert sges-alert-danger"><?= sges_icone('alerte', 16) ?> Vous ne pouvez gerer que vos propres interventions.</div>
  <?php endif; ?>
  <?php if (!($estProprietaire ?? true)): ?>
    <div class="sges-alert sges-alert-info"><?= sges_icone('cadenas', 16) ?> Cette intervention est affectee a un autre chirurgien : vous la consultez en lecture seule.</div>
  <?php endif; ?>

  <div class="sges-card mb-3">
    <div class="sges-card-body">
      <div class="row g-3">
        <div class="col-12 col-md-4"><div class="text-secondary text-small">Patient</div><div><a href="<?= e(url('/patients/' . $operation['patient_id'])) ?>"><?= e($operation['patient_prenom'] . ' ' . $operation['patient_nom']) ?></a></div></div>
        <div class="col-12 col-md-4"><div class="text-secondary text-small">Chirurgien</div><div><?= !empty($operation['chirurgien_nom']) ? 'Dr ' . e($operation['chirurgien_prenom'] . ' ' . $operation['chirurgien_nom']) : '-' ?></div></div>
        <div class="col-12 col-md-4"><div class="text-secondary text-small">Salle</div><div><?= !empty($operation['salle']) ? e($operation['salle']) : '-' ?></div></div>
        <div class="col-12 col-md-4"><div class="text-secondary text-small">Date prevue</div><div><?= e(date('d/m/Y H:i', strtotime($operation['date_prevue']))) ?></div></div>
        <div class="col-12 col-md-4"><div class="text-secondary text-small">Duree</div><div><?= !empty($operation['duree_minutes']) ? e((string) $operation['duree_minutes']) . ' min' : '-' ?></div></div>
      </div>
    </div>
  </div>

  <?php if ($peutGerer): ?>
    <div class="sges-card mb-3">
      <div class="sges-card-header">Deroulement de l'operation</div>
      <div class="sges-card-body d-flex flex-wrap gap-2 align-items-center">
        <?php if (in_array($statut, ['planifie', 'confirme'], true)): ?>
          <form method="post" action="<?= e(url('/bloc/' . $operation['id'] . '/demarrer')) ?>" class="m-0">
            <?= csrf_field() ?>
            <button type="submit" class="sges-btn sges-btn-primary"><?= sges_icone('coeur-pouls', 16) ?>Demarrer l'operation</button>
          </form>
          <span class="text-secondary text-small">Marque l'intervention comme « en cours ».</span>
        <?php elseif ($statut === 'en_cours'): ?>
          <span class="sges-badge sges-badge-warning"><?= sges_icone('coeur-pouls', 14) ?> En cours</span>
          <span class="text-secondary text-small">Terminez l'operation en saisissant le compte-rendu ci-dessous.</span>
        <?php elseif ($statut === 'termine'): ?>
          <span class="sges-badge sges-badge-success"><?= sges_icone('coche', 14) ?> Operation effectuee</span>
        <?php endif; ?>
      </div>
    </div>

    <?php // Compte-rendu post-operatoire : formulaire de cloture (en cours) ou d'edition (termine). ?>
    <?php if (in_array($statut, ['en_cours', 'termine'], true)): ?>
      <?php $crRempli = trim((string) ($operation['compte_rendu'] ?? '')); ?>
      <div class="sges-card mb-3">
        <div class="sges-card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
          <span>Compte-rendu post-operatoire</span>
          <?php if ($statut === 'termine' && $crRempli !== ''): ?>
            <a href="<?= e(url('/bloc/' . $operation['id'] . '/compte-rendu-pdf')) ?>" class="sges-btn sges-btn-sm sges-btn-doux"><?= sges_icone('fichier', 14) ?>Telecharger le PDF</a>
          <?php endif; ?>
        </div>
        <form method="post" action="<?= e(url('/bloc/' . $operation['id'] . ($statut === 'en_cours' ? '/terminer' : '/compte-rendu'))) ?>">
          <?= csrf_field() ?>
          <div class="sges-card-body">
            <textarea class="sges-input" name="compte_rendu" rows="16" style="font-family:inherit;line-height:1.5;"><?= e($crRempli !== '' ? (string) $operation['compte_rendu'] : $modeleCompteRendu) ?></textarea>
            <div class="text-secondary text-small mt-1">Structure type d'un compte-rendu operatoire : completez chaque rubrique.</div>
          </div>
          <div class="sges-card-footer d-flex justify-content-end">
            <button type="submit" class="sges-btn sges-btn-primary">
              <?= sges_icone('coche', 16) ?><?= $statut === 'en_cours' ? 'Terminer l\'operation et enregistrer' : 'Mettre a jour le compte-rendu' ?>
            </button>
          </div>
        </form>
      </div>
    <?php endif; ?>

    <div class="sges-card mb-3">
      <div class="sges-card-header">Suites : prescription de soins</div>
      <div class="sges-card-body d-flex flex-wrap gap-2 align-items-center">
        <?php if ($peutPrescrire): ?>
          <a href="<?= e(url('/patients/' . $operation['patient_id'] . '/traitements/creer')) ?>" class="sges-btn sges-btn-secondary"><?= sges_icone('coeur-pouls', 16) ?>Prescrire un traitement (soins post-op)</a>
          <span class="text-secondary text-small">Le traitement genere les soins a administrer par les infirmiers.</span>
        <?php else: ?>
          <span class="text-secondary text-small">Vous n'avez pas la permission de prescrire un traitement.</span>
        <?php endif; ?>
      </div>
    </div>
  <?php else: ?>
    <div class="sges-card mb-3">
      <div class="sges-card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span>Compte-rendu post-operatoire</span>
        <?php if ($statut === 'termine' && trim((string) ($operation['compte_rendu'] ?? '')) !== ''): ?>
          <a href="<?= e(url('/bloc/' . $operation['id'] . '/compte-rendu-pdf')) ?>" class="sges-btn sges-btn-sm sges-btn-doux"><?= sges_icone('fichier', 14) ?>Telecharger le PDF</a>
        <?php endif; ?>
      </div>
      <div class="sges-card-body"><?= $champTexte($operation['compte_rendu'] ?? null) ?></div>
    </div>
  <?php endif; ?>
</div>
