<?php
// Interface secretaire / agent d'accueil : vue administrative de la consultation (motif = type de
// consultation, pas de symptomes/histoire, pas de constantes ni d'examen clinique).
$estSecretaire = in_array($_SESSION['role'] ?? '', ['secretaire', 'agent_accueil'], true);
$libellesStatut = ['en_cours' => 'warning', 'cloturee' => 'success'];
$champTexte = static fn (?string $v): string => $v !== null && $v !== '' ? nl2br(e($v)) : '-';
$constantesAffichees = [
    'tension_arterielle' => 'Tension arterielle',
    'frequence_cardiaque' => 'Frequence cardiaque (bpm)',
    'temperature' => 'Temperature (°C)',
    'frequence_respiratoire' => 'Frequence respiratoire',
    'saturation_oxygene' => 'Saturation O2 (%)',
    'poids' => 'Poids (kg)',
    'taille' => 'Taille (cm)',
    'imc' => 'IMC (auto)',
    'glycemie' => 'Glycemie (g/L)',
    'perimetre_cranien' => 'Perimetre cranien (cm)',
];
?>
<div class="container-sges py-4">
  <a href="<?= e(url('/patients/' . $consultation['patient_id'] . '/consultations')) ?>" class="sges-lien-retour"><?= sges_icone('retour', 15) ?>Consultations du patient</a>
  <div class="sges-page-entete">
    <div>
      <h1><?= e($titre) ?></h1>
    </div>
    <div class="actions">
      <?php if ($modifiable): ?>
        <a href="<?= e(url('/consultations/' . $consultation['id'] . '/modifier')) ?>" class="sges-btn sges-btn-primary">Modifier le brouillon</a>
      <?php endif; ?>
      <?php if ($constantesSaisissables): ?>
        <a href="<?= e(url('/consultations/' . $consultation['id'] . '/constantes')) ?>" class="sges-btn sges-btn-secondary">Saisir les constantes</a>
      <?php endif; ?>
      <?php if ($cloturable): ?>
        <button type="button" class="sges-btn sges-btn-primary" data-bs-toggle="modal" data-bs-target="#modal-confirmation"
                data-action="<?= e(url('/consultations/' . $consultation['id'] . '/cloturer')) ?>"
                data-message="Cloturer cette consultation ? Elle ne sera plus librement modifiable ensuite (toute correction exigera un motif et sera versionnee), et le rendez-vous lie sera automatiquement clos (check-out).">
          Cloturer la consultation
        </button>
      <?php endif; ?>
      <?php if ($cloturable || ($consultation['statut'] ?? '') === 'cloturee'): ?>
        <form method="post" action="<?= e(url('/consultations/' . $consultation['id'] . '/programmer-suivi')) ?>" class="d-inline-flex align-items-center gap-2 m-0" title="Rendez-vous de controle, gratuit (suite a cette consultation)">
          <?= csrf_field() ?>
          <label class="text-secondary text-small mb-0" for="suivi-jours">Suivi dans</label>
          <input type="number" id="suivi-jours" name="jours" value="7" min="1" max="90" class="sges-input" style="width:70px;padding:8px 10px;">
          <span class="text-secondary text-small">jours</span>
          <button type="submit" class="sges-btn sges-btn-secondary"><?= sges_icone('calendrier', 16) ?>Programmer un RDV de suivi</button>
        </form>
      <?php endif; ?>
      <?php if ($corrigible): ?>
        <a href="<?= e(url('/consultations/' . $consultation['id'] . '/corriger')) ?>" class="sges-btn sges-btn-danger">Corriger (versionnee)</a>
      <?php endif; ?>
      <?php if ($peutPrescrire): ?>
        <a href="<?= e(url('/patients/' . $consultation['patient_id'] . '/traitements/creer')) ?>" class="sges-btn sges-btn-secondary"><?= sges_icone('coeur-pouls', 16) ?>Prescrire un traitement</a>
      <?php endif; ?>
      <?php if (\App\Models\MatriceRbac::estAutorise((int) ($_SESSION['role_id'] ?? 0), 'examens', 'view')): ?>
        <a href="<?= e(url('/consultations/' . $consultation['id'] . '/examens')) ?>" class="sges-btn sges-btn-secondary"><?= sges_icone('presse-papiers', 16) ?>Examens</a>
      <?php endif; ?>
    </div>
  </div>

  <?php if (!empty($erreurCloture)): ?>
    <div class="sges-alert sges-alert-danger"><?= e($erreurCloture) ?></div>
  <?php endif; ?>

  <?php $suivi = (string) ($_GET['suivi'] ?? ''); ?>
  <?php if ($suivi === 'erreur'): ?>
    <div class="sges-alert sges-alert-warning d-flex gap-2"><span><?= sges_icone('alerte', 18) ?></span><div>Impossible de programmer le suivi : ce medecin n'a pas d'agenda configure.</div></div>
  <?php elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $suivi) === 1): ?>
    <div class="sges-alert sges-alert-success d-flex gap-2"><span><?= sges_icone('coche', 18) ?></span><div>Rendez-vous de suivi <strong>gratuit</strong> programme le <strong><?= e(date('d/m/Y', strtotime($suivi))) ?></strong>. Il apparait dans votre agenda et dans l'espace de la patiente.</div></div>
  <?php endif; ?>

  <?php if ($alertes !== []): ?>
    <div class="sges-alert sges-alert-danger">
      <strong>Alertes critiques (3.6.3) :</strong>
      <ul class="mb-0">
        <?php foreach ($alertes as $alerte): ?>
          <li><?= e($alerte) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <?php if (($peutAffecterInterne ?? false) && ($internes ?? []) !== []): ?>
    <div class="sges-card mb-3">
      <div class="sges-card-body d-flex align-items-end gap-2 flex-wrap">
        <form method="post" action="<?= e(url('/consultations/' . $consultation['id'] . '/assigner-interne')) ?>" class="m-0 d-flex align-items-end gap-2 flex-wrap">
          <?= csrf_field() ?>
          <div class="champ" style="min-width:240px;">
            <label class="sges-label" for="interne_id">Affecter a un interne</label>
            <select class="sges-select" id="interne_id" name="interne_id">
              <option value="0">Non affecte</option>
              <?php foreach ($internes as $interne): ?>
                <option value="<?= e((string) $interne['id']) ?>" <?= (int) ($consultation['interne_id'] ?? 0) === (int) $interne['id'] ? 'selected' : '' ?>>Dr <?= e($interne['prenom'] . ' ' . $interne['nom']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <button type="submit" class="sges-btn sges-btn-secondary"><?= sges_icone('coche', 16) ?>Affecter</button>
        </form>
      </div>
    </div>
  <?php endif; ?>

  <?php if (!$estSecretaire && (int) ($consultation['dossier_medical_complet'] ?? 1) === 0): ?>
    <div class="sges-alert sges-alert-warning d-flex gap-2 mb-3" role="alert">
      <span class="flex-shrink-0"><?= sges_icone('alerte', 18) ?></span>
      <div><strong>Dossier medical a creer :</strong> ce patient n'a pas encore de dossier medical etabli. Merci de le creer / completer lors de cette consultation.</div>
    </div>
  <?php endif; ?>

  <div class="sges-card mb-3">
    <div class="sges-card-body">
      <div class="row g-3">
        <div class="col-12 col-md-4">
          <div class="text-secondary text-small">Patient</div>
          <div>
            <a href="<?= e(url('/patients/' . $consultation['patient_id'])) ?>">
              <?= e($consultation['patient_prenom'] . ' ' . $consultation['patient_nom']) ?>
            </a>
            (<?= e($consultation['numero_patient'] ?? '-') ?>)
          </div>
        </div>
        <div class="col-12 col-md-4">
          <div class="text-secondary text-small">Professionnel</div>
          <div><?= e($consultation['professionnel_prenom'] . ' ' . $consultation['professionnel_nom']) ?></div>
        </div>
        <div class="col-12 col-md-4">
          <div class="text-secondary text-small">Statut</div>
          <div><span class="badge text-bg-<?= e($libellesStatut[$consultation['statut']] ?? 'secondary') ?>"><?= e(ucfirst(str_replace('_', ' ', $consultation['statut']))) ?></span></div>
        </div>
        <div class="col-12 col-md-4">
          <div class="text-secondary text-small">Type</div>
          <div><?= e($types[$consultation['type_consultation']] ?? $consultation['type_consultation']) ?></div>
        </div>
        <div class="col-12 col-md-4">
          <div class="text-secondary text-small">Debut</div>
          <div><?= e($consultation['heure_debut']) ?></div>
        </div>
        <div class="col-12 col-md-4">
          <div class="text-secondary text-small">Fin (cloture)</div>
          <div><?= e($consultation['heure_fin'] ?? '-') ?></div>
        </div>
        <?php if ($consultation['rendez_vous_id'] !== null): ?>
          <div class="col-12 col-md-4">
            <div class="text-secondary text-small">Rendez-vous lie</div>
            <div><a href="<?= e(url('/rendez-vous/' . $consultation['rendez_vous_id'])) ?>">Rendez-vous #<?= e((string) $consultation['rendez_vous_id']) ?></a></div>
          </div>
        <?php endif; ?>
        <div class="col-12">
          <div class="text-secondary text-small"><?= $estSecretaire ? 'Type de consultation' : 'Motif' ?></div>
          <div><?= $champTexte($consultation['motif']) ?></div>
        </div>
        <?php if (!$estSecretaire): ?>
        <div class="col-12 col-md-6">
          <div class="text-secondary text-small">Histoire de la maladie</div>
          <div><?= $champTexte($consultation['histoire_maladie']) ?></div>
        </div>
        <div class="col-12 col-md-6">
          <div class="text-secondary text-small">Symptomes</div>
          <div><?= $champTexte($consultation['symptomes']) ?></div>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <?php // Details medicaux (constantes, examen/diagnostic/traitement) : masques pour le secretaire
  // et l'agent d'accueil, qui ne voient que l'administratif de la consultation (17/07/2026). ?>
  <?php if (!$estSecretaire): ?>
  <div class="sges-card mb-3">
    <div class="sges-card-header">Constantes medicales</div>
    <div class="sges-card-body">
      <div class="row g-3">
        <?php foreach ($constantesAffichees as $champ => $libelle): ?>
          <div class="col-6 col-md-3 col-lg-2">
            <div class="text-secondary text-small"><?= e($libelle) ?></div>
            <div><?= e((string) ($consultation[$champ] ?? '-')) ?: '-' ?></div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <div class="sges-card mb-3">
    <div class="sges-card-header">Examen clinique, diagnostic et traitement</div>
    <div class="sges-card-body">
      <div class="row g-3">
        <div class="col-12 col-md-6">
          <div class="text-secondary text-small">Examen clinique</div>
          <div><?= $champTexte($consultation['examen_clinique']) ?></div>
        </div>
        <div class="col-12 col-md-6">
          <div class="text-secondary text-small">Observations</div>
          <div><?= $champTexte($consultation['observations']) ?></div>
        </div>
        <div class="col-12 col-md-4">
          <div class="text-secondary text-small">Diagnostic principal</div>
          <div><?= $champTexte($consultation['diagnostic_principal']) ?></div>
        </div>
        <div class="col-12 col-md-4">
          <div class="text-secondary text-small">Niveau de certitude</div>
          <div><?= e($consultation['certitude_diagnostic'] !== null ? ($certitudes[$consultation['certitude_diagnostic']] ?? $consultation['certitude_diagnostic']) : '-') ?></div>
        </div>
        <div class="col-12 col-md-4">
          <div class="text-secondary text-small">Diagnostics secondaires</div>
          <div><?= $champTexte($consultation['diagnostics_secondaires']) ?></div>
        </div>
        <div class="col-12">
          <div class="text-secondary text-small">Traitement</div>
          <div><?= $champTexte($consultation['traitement']) ?></div>
        </div>
      </div>
    </div>
  </div>
  <?php endif; // fin details medicaux masques pour le secretaire ?>

  <?php if ($versions !== []): ?>
    <div class="sges-card mb-3">
      <div class="sges-card-header">Versions historisees (corrections post-cloture, RCS-003)</div>
      <div class="table-responsive">
        <table class="sges-table table-hover">
          <thead>
            <tr>
              <th>Date de la correction</th>
              <th>Motif</th>
              <th>Auteur</th>
              <th>Etat anterieur</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($versions as $version): ?>
              <tr>
                <td><?= e($version['created_at']) ?></td>
                <td><?= e($version['motif_correction']) ?></td>
                <td><?= e($version['utilisateur_prenom'] . ' ' . $version['utilisateur_nom']) ?></td>
                <td>
                  <details>
                    <summary>Afficher</summary>
                    <?php $contenu = json_decode((string) $version['contenu_avant'], true) ?? []; ?>
                    <dl class="mb-0 text-small">
                      <?php foreach ($contenu as $champ => $valeurAvant): ?>
                        <?php if ($valeurAvant !== null && $valeurAvant !== ''): ?>
                          <dt><?= e(ucfirst(str_replace('_', ' ', (string) $champ))) ?></dt>
                          <dd><?= e((string) $valeurAvant) ?></dd>
                        <?php endif; ?>
                      <?php endforeach; ?>
                    </dl>
                  </details>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/../components/confirmation-modal.php'; ?>
