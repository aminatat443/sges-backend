<?php
// Seed de demonstration du module Stock & Equipements (#10).
require __DIR__ . '/../../config/bootstrap.php';
use App\Services\Database;
$d = Database::getConnection();

// Etablissement principal = celui du Dr Diop (compte demo principal).
$etab = (int) $d->query("SELECT etablissement_id FROM utilisateurs WHERE email='medecindiop@sges.sn' LIMIT 1")->fetchColumn();
if ($etab <= 0) { $etab = (int) $d->query("SELECT id FROM etablissements ORDER BY id LIMIT 1")->fetchColumn(); }

$roleId = (int) $d->query("SELECT id FROM roles WHERE nom='gestionnaire_stock' LIMIT 1")->fetchColumn();

// Compte gestionnaire de stock demo.
$exist = $d->prepare("SELECT id FROM utilisateurs WHERE email='gestionnaire@sges.sn'");
$exist->execute();
if ($exist->fetchColumn() === false) {
    $hash = password_hash('Sges@2026!', PASSWORD_DEFAULT);
    $d->prepare("INSERT INTO utilisateurs (etablissement_id, role_id, nom, prenom, email, mot_de_passe, statut, created_at, updated_at)
                 VALUES (:e,:r,'Ndour','Awa','gestionnaire@sges.sn',:h,'actif',NOW(),NOW())")
      ->execute(['e'=>$etab,'r'=>$roleId,'h'=>$hash]);
    echo "Compte gestionnaire@sges.sn cree.\n";
} else {
    echo "Compte gestionnaire@sges.sn deja present.\n";
}

// Articles de stock (idempotent par nom+etablissement).
$articles = [
    ['medicament','Paracetamol 500mg','MED-PARA-500','boite',120,30],
    ['medicament','Amoxicilline 1g','MED-AMOX-1G','boite',18,25],   // sous seuil
    ['medicament','Serum physiologique 0,9%','MED-SERUM','flacon',60,20],
    ['consommable','Gants nitrile (M)','CON-GANT-M','boite',8,15],   // sous seuil
    ['consommable','Compresses steriles','CON-COMP','sachet',200,50],
    ['consommable','Seringues 5ml','CON-SER-5','boite',45,20],
];
$stmtA = $d->prepare("SELECT id FROM stock_articles WHERE nom=:n AND etablissement_id=:e");
$insA = $d->prepare("INSERT INTO stock_articles (etablissement_id,categorie,nom,code,unite,quantite,seuil_alerte) VALUES (:e,:c,:n,:code,:u,:q,:s)");
$nA=0;
foreach ($articles as [$cat,$nom,$code,$unite,$q,$seuil]) {
    $stmtA->execute(['n'=>$nom,'e'=>$etab]);
    if ($stmtA->fetchColumn()===false) { $insA->execute(['e'=>$etab,'c'=>$cat,'n'=>$nom,'code'=>$code,'u'=>$unite,'q'=>$q,'s'=>$seuil]); $nA++; }
}
echo "Articles inseres: $nA\n";

// Equipements (certains avec nettoyage du).
$equipements = [
    ['Autoclave B-200','EQP-AUTO','Sterilisation','operationnel',7,'-2 days'],   // du
    ['Echographe GE','EQP-ECHO','Radiologie','operationnel',30,'+20 days'],
    ['Respirateur ICU','EQP-RESP','Reanimation','en_maintenance',15,null],
    ['Table operatoire 3','EQP-TABLE','Bloc','en_nettoyage',3,'-1 days'],          // du
    ['Moniteur multiparam','EQP-MONI','Urgences','operationnel',10,'+5 days'],
];
$stmtE = $d->prepare("SELECT id FROM equipements WHERE nom=:n AND etablissement_id=:e");
$insE = $d->prepare("INSERT INTO equipements (etablissement_id,nom,code,localisation,statut,frequence_nettoyage_jours,dernier_nettoyage_at,prochain_nettoyage_at)
                     VALUES (:e,:n,:code,:loc,:st,:freq,:dern,:proch)");
$nE=0;
foreach ($equipements as [$nom,$code,$loc,$st,$freq,$proch]) {
    $stmtE->execute(['n'=>$nom,'e'=>$etab]);
    if ($stmtE->fetchColumn()===false) {
        $prochain = $proch ? (new DateTimeImmutable($proch))->format('Y-m-d H:i:s') : null;
        $dernier = $proch ? (new DateTimeImmutable($proch))->modify("-$freq days")->format('Y-m-d H:i:s') : null;
        $insE->execute(['e'=>$etab,'n'=>$nom,'code'=>$code,'loc'=>$loc,'st'=>$st,'freq'=>$freq,'dern'=>$dernier,'proch'=>$prochain]);
        $nE++;
    }
}
echo "Equipements inseres: $nE\n";
echo "Etablissement demo: $etab\n";
