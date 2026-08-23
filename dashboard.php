<?php
require_once __DIR__ . '/includes/init.php';
exiger_connexion();
require_once __DIR__ . '/includes/icons.php';

$u = utilisateur_courant();
$pdo = getConnexionPDO();
$titre_page = 'Tableau de bord';

// ------------------------------------------------------------------
// Construction des filtres selon le rôle
// ------------------------------------------------------------------
$conditionRole = '';
$parametres = [];
if ($u['role'] === 'utilisateur') {
    $conditionRole = 'WHERE t.utilisateur_id = :uid';
    $parametres[':uid'] = $u['id'];
} elseif ($u['role'] === 'technicien') {
    $conditionRole = 'WHERE t.technicien_id = :uid';
    $parametres[':uid'] = $u['id'];
}
// administrateur / direction : pas de filtre -> vue globale

// ------------------------------------------------------------------
// Compteurs par statut
// ------------------------------------------------------------------
$sqlCompteurs = "SELECT t.statut, COUNT(*) AS total FROM tickets t $conditionRole GROUP BY t.statut";
$stmt = $pdo->prepare($sqlCompteurs);
$stmt->execute($parametres);
$compteurs = ['Nouveau' => 0, 'Assigné' => 0, 'En cours' => 0, 'Résolu' => 0, 'Fermé' => 0];
foreach ($stmt->fetchAll() as $ligne) {
    $compteurs[$ligne['statut']] = (int) $ligne['total'];
}
$totalTickets = array_sum($compteurs);
$totalOuverts = $compteurs['Nouveau'] + $compteurs['Assigné'] + $compteurs['En cours'];

// Tickets en retard (dépassement du SLA indicatif de la priorité, non résolus)
$sqlRetard = "SELECT COUNT(*) FROM tickets t
              JOIN priorites p ON p.id = t.priorite_id
              " . ($conditionRole ? $conditionRole . ' AND' : 'WHERE') . "
              t.statut NOT IN ('Résolu','Fermé')
              AND TIMESTAMPDIFF(HOUR, t.date_creation, NOW()) > p.delai_resolution_heures";
$stmt = $pdo->prepare($sqlRetard);
$stmt->execute($parametres);
$enRetard = (int) $stmt->fetchColumn();

// ------------------------------------------------------------------
// Derniers tickets
// ------------------------------------------------------------------
$sqlListe = "SELECT t.*, c.nom AS categorie_nom, pr.nom AS priorite_nom, pr.couleur AS priorite_couleur,
                    d.nom AS declarant_nom, d.prenom AS declarant_prenom,
                    tech.nom AS technicien_nom, tech.prenom AS technicien_prenom
             FROM tickets t
             JOIN categories c ON c.id = t.categorie_id
             JOIN priorites pr ON pr.id = t.priorite_id
             JOIN utilisateurs d ON d.id = t.utilisateur_id
             LEFT JOIN utilisateurs tech ON tech.id = t.technicien_id
             $conditionRole
             ORDER BY t.date_creation DESC
             LIMIT 8";
$stmt = $pdo->prepare($sqlListe);
$stmt->execute($parametres);
$derniersTickets = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-head">
  <div>
    <span class="eyebrow">Vue d'ensemble</span>
    <h1>Bonjour, <?= e($u['prenom']) ?> 👋</h1>
    <p>Voici l'état des incidents <?= $u['role'] === 'utilisateur' ? 'que vous avez déclarés' : ($u['role'] === 'technicien' ? 'qui vous sont assignés' : 'sur l\'ensemble de l\'établissement') ?>.</p>
  </div>
  <?php if ($u['role'] === 'utilisateur'): ?>
    <a href="<?= url('tickets/creer.php') ?>" class="btn btn-accent"><?= icon('plus') ?> Déclarer un incident</a>
  <?php endif; ?>
</div>

<div class="grille-stats">
  <div class="stat-carte" style="--barre:var(--azure-500)">
    <div class="stat-carte__label">Total</div>
    <div class="stat-carte__valeur"><?= $totalTickets ?></div>
    <div class="stat-carte__sous">tickets enregistrés</div>
  </div>
  <div class="stat-carte" style="--barre:var(--amber-500)">
    <div class="stat-carte__label">En traitement</div>
    <div class="stat-carte__valeur"><?= $totalOuverts ?></div>
    <div class="stat-carte__sous">nouveau, assigné ou en cours</div>
  </div>
  <div class="stat-carte" style="--barre:var(--leaf-600)">
    <div class="stat-carte__label">Résolus</div>
    <div class="stat-carte__valeur"><?= $compteurs['Résolu'] + $compteurs['Fermé'] ?></div>
    <div class="stat-carte__sous">résolus ou fermés</div>
  </div>
  <div class="stat-carte" style="--barre:var(--rust-600)">
    <div class="stat-carte__label">En dépassement de délai</div>
    <div class="stat-carte__valeur"><?= $enRetard ?></div>
    <div class="stat-carte__sous">au-delà du délai cible de la priorité</div>
  </div>
</div>

<div class="carte">
  <div class="carte__entete">
    <h2>Derniers tickets</h2>
    <a href="<?= url('tickets/liste.php') ?>" class="btn btn-secondaire btn-sm">Voir tout</a>
  </div>
  <div class="carte__corps" style="padding:0;">
    <?php if (empty($derniersTickets)): ?>
      <div class="etat-vide">
        <?= icon('ticket') ?>
        <h3>Aucun ticket pour le moment</h3>
        <p>Les incidents déclarés apparaîtront ici.</p>
      </div>
    <?php else: ?>
      <div class="table-wrap">
      <table class="tableau">
        <thead>
          <tr>
            <th>Ticket</th><th>Titre</th><th>Catégorie</th><th>Priorité</th>
            <th>Déclarant</th><th>Technicien</th><th>Statut</th><th>Créé le</th><th></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($derniersTickets as $t): ?>
          <tr>
            <td class="cellule-num"><?= e($t['numero_ticket']) ?></td>
            <td class="cellule-titre"><?= e($t['titre']) ?></td>
            <td><?= e($t['categorie_nom']) ?></td>
            <td><?= badge_priorite($t['priorite_nom'], $t['priorite_couleur']) ?></td>
            <td><?= e($t['declarant_prenom'] . ' ' . $t['declarant_nom']) ?></td>
            <td><?= $t['technicien_nom'] ? e($t['technicien_prenom'] . ' ' . $t['technicien_nom']) : '<span class="texte-muet">Non assigné</span>' ?></td>
            <td><?= badge_statut($t['statut']) ?></td>
            <td class="texte-sm texte-muet"><?= formater_date($t['date_creation'], 'd/m/Y') ?></td>
            <td><a href="<?= url('tickets/detail.php?id=' . $t['id']) ?>" class="btn btn-fantome btn-sm">Ouvrir</a></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
