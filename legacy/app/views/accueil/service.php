<?php
$estPatient = !empty($_SESSION['patient_id']);
$type = $service['type'] ?? 'rdv';
$estTicket = $type === 'ticket';
$estPrescription = $type === 'prescription';
$libelleCta = $estTicket ? 'Programmer une consultation' : ($estPrescription ? 'Prendre une consultation' : 'Prendre rendez-vous');
$tarifService = $service['tarif'] ?? ($estTicket ? '3 000 FCFA' : ($estPrescription ? 'Selon prescription' : '3 000 – 8 000 FCFA'));

// Cible du bouton selon l'etat de connexion et le type de service. Pour un service "sur prescription"
// (laboratoire), on ne reserve pas l'analyse : on oriente vers une consultation de medecine generale.
if ($estPatient) {
    if ($estTicket) {
        $lienCta = e(url('/espace/admission/' . $service['slug']));
    } elseif ($estPrescription) {
        $lienCta = e(url('/espace/admission/medecine-generale'));
    } else {
        $lienCta = e(url('/espace/rendez-vous/nouveau'));
    }
    $attrCta = '';
} else {
    $lienCta = '#';
    $attrCta = 'data-ouvrir-connexion';
}
?>
<section class="portail-service-hero">
  <div class="portail-conteneur">
    <a href="<?= e(url('/')) ?>#services" class="portail-retour-lien"><?= sges_icone('retour', 15) ?> Tous les services</a>
    <div class="portail-service-hero-tete">
      <span class="portail-service-hero-ico"><?= sges_icone($service['icone'], 30) ?></span>
      <div>
        <?php $badgeType = $estTicket ? ['type-ticket', 'coche', 'Sans rendez-vous'] : ($estPrescription ? ['type-prescription', 'info', 'Sur prescription'] : ['type-rdv', 'calendrier', 'Sur rendez-vous']); ?>
        <span class="portail-pastille <?= $badgeType[0] ?>" style="margin-bottom:10px;"><?= sges_icone($badgeType[1], 14) ?> <?= e($badgeType[2]) ?></span>
        <h1><?= e($service['titre']) ?></h1>
        <p><?= e($service['description']) ?></p>
      </div>
    </div>
  </div>
</section>

<section class="portail-section">
  <div class="portail-conteneur portail-service-grid">
    <div>
      <div class="portail-carte">
        <h3 style="margin-bottom:10px;">Présentation</h3>
        <p style="line-height:1.7;color:var(--sges-text-secondary,#475569);"><?= e($service['detail']) ?></p>
        <div class="portail-service-points">
          <?php foreach (($service['points'] ?? []) as $point): ?>
            <div class="portail-service-point"><span class="ico"><?= sges_icone('coche', 15) ?></span> <?= e($point) ?></div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <aside>
      <div class="portail-carte portail-cta-carte">
        <?php if ($estTicket): ?>
          <span class="portail-pastille"><?= sges_icone('coche', 15) ?> Sans rendez-vous</span>
          <h3>Consultation directe</h3>
          <p>Pas de rendez-vous : prenez un ticket d'admission pour le jour de votre choix et présentez-vous aux horaires d'ouverture. Votre reçu vous permet de passer directement.</p>
        <?php elseif ($estPrescription): ?>
          <span class="portail-pastille"><?= sges_icone('info', 15) ?> Sur prescription</span>
          <h3>Sur prescription médicale</h3>
          <p>Les analyses ne se réservent pas en ligne : elles sont prescrites par votre médecin lors d'une consultation. Prenez d'abord une consultation ; vos résultats seront ensuite téléchargeables dans votre espace.</p>
        <?php else: ?>
          <span class="portail-pastille"><?= sges_icone('calendrier', 15) ?> Sur rendez-vous</span>
          <h3>Prendre rendez-vous</h3>
          <p>Réservez un créneau libre du praticien (consultation de 30 min) et réglez votre ticket en ligne. Seuls les jours avec des créneaux libres sont proposés.</p>
        <?php endif; ?>
        <div class="portail-cta-prix">
          <span><?= $estPrescription ? 'Analyses' : 'Tarif de la consultation' ?></span>
          <strong><?= e($tarifService) ?></strong>
        </div>
        <a href="<?= $lienCta ?>" <?= $attrCta ?> class="portail-btn portail-btn-primaire portail-btn-bloc portail-btn-lg"><?= sges_icone($estTicket || $estPrescription ? 'coche' : 'calendrier', 18) ?><?= e($libelleCta) ?></a>
        <?php if (!$estPatient): ?><div style="text-align:center;margin-top:10px;font-size:13px;color:var(--sges-text-muted,#94A3B8);">Connexion requise</div><?php endif; ?>
      </div>

      <div class="portail-carte">
        <h3 style="margin-bottom:12px;"><?= sges_icone('horloge', 17) ?> Horaires d'ouverture</h3>
        <div class="portail-horaires">
          <div><span>Lundi – Vendredi</span><strong>08h00 – 13h00</strong></div>
          <div><span>Samedi – Dimanche</span><strong class="ferme">Fermé</strong></div>
          <div><span>Urgences</span><strong>24h/24 · 7j/7</strong></div>
        </div>
      </div>
    </aside>
  </div>
</section>

<section class="portail-section alt">
  <div class="portail-conteneur">
    <div class="portail-section-titre"><h2 style="font-size:24px;">Autres services</h2></div>
    <div class="portail-grille">
      <?php foreach (array_slice($autres, 0, 4) as $s): ?>
        <a href="<?= e(url('/service/' . $s['slug'])) ?>" class="portail-service" style="text-decoration:none;display:block;">
          <span class="ico"><?= sges_icone($s['icone'], 22) ?></span>
          <h3><?= e($s['titre']) ?></h3>
          <p><?= e($s['description']) ?></p>
          <?php $tc = $s['type'] === 'ticket' ? 'type-ticket' : ($s['type'] === 'prescription' ? 'type-prescription' : 'type-rdv'); ?>
          <span class="repere <?= $tc ?>"><?= $s['type'] === 'ticket' ? 'Sans rendez-vous' : ($s['type'] === 'prescription' ? 'Sur prescription' : 'Sur rendez-vous') ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
