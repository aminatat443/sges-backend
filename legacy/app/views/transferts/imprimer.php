<?php
/**
 * Fiche de transfert imprimable (chapitre 3.4.15, 14/07/2026) : document autonome A4,
 * a signer manuellement sur papier par le medecin responsable apres impression.
 * Rendu hors layout applicatif.
 */
$libellesPriorite = [
    'normale' => 'Normale',
    'rapide' => 'Rapide',
    'urgente' => 'Urgente',
    'critique' => 'Critique',
];
$agePatient = (new DateTime($transfert['patient_date_naissance']))->diff(new DateTime())->y;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Transfert - <?= e($transfert['patient_prenom'] . ' ' . $transfert['patient_nom']) ?></title>
  <style>
    :root { color-scheme: light; }
    * { box-sizing: border-box; margin: 0; }
    body { font-family: 'Inter', 'Segoe UI', system-ui, sans-serif; font-size: 13px; line-height: 1.5; color: #0F172A; background: #F1F5F9; }
    .feuille {
      max-width: 800px; min-height: 1050px; margin: 24px auto; padding: 48px 56px;
      background: #fff; box-shadow: 0 4px 24px rgba(0, 0, 0, 0.08); display: flex; flex-direction: column;
    }
    .entete { display: flex; justify-content: space-between; gap: 24px; padding-bottom: 20px; border-bottom: 2px solid #2563EB; }
    .entete h2 { font-size: 17px; color: #2563EB; }
    .entete .detail { color: #475569; font-size: 12px; }
    .entete .bloc-droit { text-align: right; }
    .titre-document { text-align: center; margin: 28px 0 6px; font-size: 20px; letter-spacing: 0.08em; font-weight: 700; }
    .sous-titre-document { text-align: center; color: #475569; font-size: 12.5px; margin-bottom: 24px; }
    .section { margin-bottom: 22px; }
    .section h3 { font-size: 12px; text-transform: uppercase; letter-spacing: 0.05em; color: #64748B; margin-bottom: 8px; border-bottom: 1px solid #E2E8F0; padding-bottom: 4px; }
    .grille { display: flex; flex-wrap: wrap; gap: 12px 32px; }
    .champ { min-width: 180px; }
    .champ .libelle { font-size: 10.5px; text-transform: uppercase; letter-spacing: 0.05em; color: #64748B; }
    .champ .valeur { font-weight: 600; }
    .bloc-etab { padding: 12px 16px; background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 10px; }
    .bloc-etab .nom { font-weight: 700; font-size: 14px; }
    .fleche { text-align: center; font-size: 22px; color: #2563EB; margin: 8px 0; }
    .texte-libre { white-space: pre-wrap; }
    .pied { margin-top: auto; padding-top: 24px; }
    .signatures { display: flex; gap: 40px; }
    .signature { flex: 1; }
    .signature .role { font-size: 12px; color: #475569; margin-bottom: 4px; }
    .cadre-signature { height: 90px; border: 1px dashed #94A3B8; border-radius: 8px; margin-top: 6px; }
    .mention { font-size: 10px; color: #94A3B8; text-align: center; margin-top: 20px; }
    .avertissement { padding: 10px 14px; background: #FEF3C7; border-radius: 8px; color: #92400E; font-size: 12px; margin-bottom: 20px; }
    .barre-actions { max-width: 800px; margin: 16px auto 0; display: flex; gap: 10px; justify-content: flex-end; }
    .barre-actions button, .barre-actions a {
      display: inline-flex; align-items: center; gap: 8px; height: 42px; padding: 0 22px; border-radius: 999px;
      border: 0; cursor: pointer; text-decoration: none; font-family: inherit; font-size: 14px; font-weight: 600;
    }
    .barre-actions .principal { background: #2563EB; color: #fff; }
    .barre-actions .secondaire { background: #fff; color: #0F172A; border: 1px solid #CBD5E1; }
    @media print {
      body { background: #fff; }
      .feuille { margin: 0; max-width: none; min-height: auto; box-shadow: none; padding: 24px 8px; }
      .barre-actions { display: none; }
    }
    @page { size: A4; margin: 14mm; }
  </style>
</head>
<body>
  <div class="barre-actions">
    <a href="<?= e(url('/patients/' . $transfert['patient_id'] . '/transferts')) ?>" class="secondaire">Retour</a>
    <a href="<?= e(url('/transferts/' . $transfert['id'] . '/pdf')) ?>" class="secondaire">Telecharger le PDF</a>
    <button type="button" class="principal" onclick="window.print()">Imprimer</button>
  </div>

  <div class="feuille">
    <div class="entete">
      <div>
        <h2><?= e($transfert['etablissement_source_nom']) ?></h2>
        <?php if (!empty($transfert['source_adresse'])): ?><div class="detail"><?= e($transfert['source_adresse']) ?><?= !empty($transfert['source_commune']) ? e(', ' . $transfert['source_commune']) : '' ?></div><?php endif; ?>
        <?php if (!empty($transfert['source_telephone'])): ?><div class="detail">Tel : <?= e($transfert['source_telephone']) ?></div><?php endif; ?>
      </div>
      <div class="bloc-droit">
        <div class="detail">Reference : TR-<?= e(str_pad((string) $transfert['id'], 6, '0', STR_PAD_LEFT)) ?></div>
        <div class="detail">Date : <?= e(date('d/m/Y', strtotime($transfert['date_demande']))) ?></div>
      </div>
    </div>

    <div class="titre-document">FICHE DE TRANSFERT</div>
    <div class="sous-titre-document">Transfert de patient et de dossier medical</div>

    <div class="avertissement">
      Ce document doit etre signe manuellement par le medecin responsable avant tout transfert effectif du patient.
    </div>

    <div class="section">
      <h3>Patient</h3>
      <div class="grille">
        <div class="champ"><div class="libelle">Nom et prenom</div><div class="valeur"><?= e($transfert['patient_prenom'] . ' ' . $transfert['patient_nom']) ?></div></div>
        <div class="champ"><div class="libelle">N° dossier</div><div class="valeur"><?= e($transfert['numero_patient'] ?? '-') ?></div></div>
        <div class="champ"><div class="libelle">Date de naissance</div><div class="valeur"><?= e(date('d/m/Y', strtotime($transfert['patient_date_naissance']))) ?> (<?= e((string) $agePatient) ?> ans)</div></div>
        <div class="champ"><div class="libelle">Sexe</div><div class="valeur"><?= $transfert['patient_sexe'] === 'M' ? 'Masculin' : 'Feminin' ?></div></div>
      </div>
    </div>

    <div class="section">
      <h3>Etablissements</h3>
      <div class="bloc-etab">
        <div class="libelle" style="font-size:10.5px;color:#64748B;text-transform:uppercase;">Etablissement d'origine</div>
        <div class="nom"><?= e($transfert['etablissement_source_nom']) ?></div>
      </div>
      <div class="fleche">&#8595;</div>
      <div class="bloc-etab">
        <div class="libelle" style="font-size:10.5px;color:#64748B;text-transform:uppercase;">Etablissement destinataire</div>
        <div class="nom"><?= e($transfert['etablissement_destinataire_nom']) ?><?= !empty($transfert['destinataire_commune']) ? e(' - ' . $transfert['destinataire_commune']) : '' ?></div>
      </div>
    </div>

    <div class="section">
      <h3>Motif et priorite</h3>
      <div class="grille" style="margin-bottom:10px;">
        <div class="champ"><div class="libelle">Priorite</div><div class="valeur"><?= e($libellesPriorite[$transfert['priorite']] ?? $transfert['priorite']) ?></div></div>
        <div class="champ"><div class="libelle">Consentement du patient</div><div class="valeur"><?= (int) $transfert['consentement_donne'] === 1 ? 'Recueilli' : 'Non renseigne' ?></div></div>
        <div class="champ"><div class="libelle">Demande par</div><div class="valeur"><?= e($transfert['demandeur_prenom'] . ' ' . $transfert['demandeur_nom']) ?></div></div>
      </div>
      <div class="champ" style="width:100%;"><div class="libelle">Motif</div><div class="valeur texte-libre"><?= e($transfert['motif']) ?></div></div>
      <?php if (!empty($transfert['observations'])): ?>
        <div class="champ" style="width:100%;margin-top:8px;"><div class="libelle">Observations</div><div class="valeur texte-libre" style="font-weight:400;"><?= e($transfert['observations']) ?></div></div>
      <?php endif; ?>
    </div>

    <div class="pied">
      <div class="signatures">
        <div class="signature">
          <div class="role">Medecin responsable (nom, signature et cachet)</div>
          <div class="cadre-signature"></div>
        </div>
        <div class="signature">
          <div class="role">Fait a <?= !empty($transfert['source_commune']) ? e($transfert['source_commune']) : '.....................'; ?>, le</div>
          <div class="cadre-signature"></div>
        </div>
      </div>
      <div class="mention">
        Document genere par le SGES.
        Le transfert n'est effectif qu'apres signature manuelle du medecin responsable et acceptation par l'etablissement destinataire.
      </div>
    </div>
  </div>

  <script>window.addEventListener('load', function () { window.print(); });</script>
</body>
</html>
