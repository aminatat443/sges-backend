<?php
$estRdv = $ticket !== null && !empty($ticket['date_rdv']);
if ($ticket !== null) {
    $jour = $estRdv
        ? date('d/m/Y', strtotime((string) $ticket['date_rdv'])) . ' à ' . substr((string) $ticket['heure_rdv'], 0, 5)
        : (!empty($ticket['date_admission']) ? date('d/m/Y', strtotime((string) $ticket['date_admission'])) : '—');
    $nom = trim((string) (($ticket['patient_prenom'] ?? '') . ' ' . ($ticket['patient_nom'] ?? '')));
}
?>
<section class="portail-section">
  <div class="portail-conteneur" style="max-width:520px;">
    <div class="portail-carte" style="text-align:center;border:2px solid <?= $valide ? 'var(--sges-success,#44B374)' : 'var(--sges-danger,#EF4444)' ?>;">
      <div style="width:74px;height:74px;border-radius:50%;display:grid;place-items:center;margin:6px auto 14px;background:<?= $valide ? 'rgba(68,179,116,.15)' : 'rgba(239,68,68,.12)' ?>;color:<?= $valide ? '#2f8552' : '#b91c1c' ?>;">
        <?= sges_icone($valide ? 'coche' : 'alerte', 34) ?>
      </div>
      <?php if ($valide): ?>
        <h1 style="font-size:24px;color:#2f8552;margin-bottom:4px;">Reçu authentique</h1>
        <p style="color:var(--sges-text-secondary,#475569);margin-bottom:18px;">Ce ticket a bien été émis et payé au CHU Novacare.</p>
        <div class="sges-fiche" style="text-align:left;">
          <div><div class="libelle">N° ticket</div><div class="valeur"><?= e($ticket['numero_ticket']) ?></div></div>
          <div><div class="libelle">Patient</div><div class="valeur"><?= e($nom) ?></div></div>
          <div><div class="libelle">Service</div><div class="valeur"><?= e($ticket['service_libelle'] ?? 'Consultation') ?></div></div>
          <div><div class="libelle"><?= $estRdv ? 'Rendez-vous' : 'Jour' ?></div><div class="valeur"><?= e($jour) ?></div></div>
          <?php if (!empty($ticket['praticien_nom'])): ?><div><div class="libelle">Praticien</div><div class="valeur"><?= e($ticket['praticien_nom']) ?></div></div><?php endif; ?>
          <div><div class="libelle">Montant</div><div class="valeur"><?= e(number_format((float) $ticket['montant'], 0, ',', ' ')) ?> FCFA</div></div>
          <div><div class="libelle">Statut</div><div class="valeur"><span class="sges-badge sges-badge-success">Payé</span></div></div>
        </div>
      <?php else: ?>
        <h1 style="font-size:24px;color:#b91c1c;margin-bottom:4px;">Reçu non valide</h1>
        <p style="color:var(--sges-text-secondary,#475569);margin:0;">Ce reçu est introuvable, non payé ou le code de vérification ne correspond pas. Ne pas accepter ce ticket.</p>
      <?php endif; ?>
    </div>
    <p style="text-align:center;margin-top:14px;font-size:12.5px;color:var(--sges-text-muted,#94A3B8);">Vérification officielle CHU Novacare</p>
  </div>
</section>
