<?php
// ============================================================
// VUE : page web pour appeler une équipe de pompiers
// Ouvrir : http://localhost/caszerne/ (ou /index.php)
// ============================================================

// On charge la classe Caserne (qui charge aussi Periode, Pompier, Collection)
require_once __DIR__ . '/src/Caserne.php';

// On démarre la session : elle permet de GARDER les périodes en mémoire
// d'un clic à l'autre (donc les pompiers déjà en mission restent en mission).
session_start();

// Les 4 tranches, pour afficher leur nom dans la page
$tranches = [1 => 'Nuit (0h-6h)', 2 => 'Matinée (6h-12h)', 3 => 'Après-midi (12h-18h)', 4 => 'Soirée (18h-0h)'];

// Les noms des statuts, pour afficher un mot au lieu de 'm', 't', 'd'
$statuts = ['m' => 'En mission', 't' => 'Au travail', 'd' => 'Disponible'];

// Valeurs par défaut du formulaire (la base contient la semaine du 06/06/2022)
$date = '2022-06-06';
$tranche = 1;
$nb = 4;

// Variables pour le résultat (vides tant qu'on n'a pas cliqué sur le bouton)
$lignes = [];       // les pompiers appelés (pour le tableau)
$messageBips = '';  // les messages "Appel du bip n°..."
$nbAppeles = null;  // le nombre de pompiers appelés
$erreur = '';

// Si le formulaire a été envoyé (on a cliqué sur "Appeler l'équipe")
// Bouton "Réinitialiser" : on efface la mémoire, tous les pompiers redeviennent libres
if (isset($_POST['reset'])) {
    unset($_SESSION['periodes']);

// Sinon, si le formulaire "Appeler l'équipe" a été envoyé
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // 1. On récupère ce que l'utilisateur a saisi
    $date = $_POST['date'] ?? '';
    $tranche = (int)($_POST['tranche'] ?? 0);
    $nb = (int)($_POST['nb'] ?? 0);

    // 2. On vérifie que les valeurs sont correctes
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !isset($tranches[$tranche]) || $nb < 1) {
        $erreur = "Valeurs invalides.";
    } else {
        // 3. On crée la caserne et la période (la période lit la base)
        $caserne = new Caserne();

        // Clé qui identifie la période, par exemple "2022-06-06_1"
        $cle = $date . '_' . $tranche;

        // Si cette période n'est pas encore en mémoire, on la crée (lecture de la base).
        // Sinon on réutilise celle de la session : ses pompiers en mission y sont restés.
        if (!isset($_SESSION['periodes'][$cle])) {
            $_SESSION['periodes'][$cle] = new Periode($date, $tranche);
        }
        $periode = $_SESSION['periodes'][$cle];

        // 4. On regarde qui va être choisi, AVANT l'appel, pour noter leur statut de départ
        $equipe = $periode->SelectEquipe($nb);
        foreach ($equipe as $pompier) {
            $lignes[] = [
                'pompier' => $pompier,
                'avant'   => $pompier->GetStatut($periode),  // 'd' ou 't'
            ];
        }

        // 5. On appelle vraiment l'équipe.
        // ob_start() : capturent le texte affiché par Appeler()
        // pour pouvoir l'afficher où on veut dans la page.
        ob_start();
        $nbAppeles = $caserne->AppelEquipe($periode, $nb);
        $messageBips = ob_get_clean();

        // 6. On note le statut APRÈS l'appel : il doit être 'm' (en mission)
        foreach ($lignes as $i => $ligne) {
            $lignes[$i]['apres'] = $ligne['pompier']->GetStatut($periode);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>CIS - Appel d'une équipe</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 750px; margin: 30px auto; }
        table { border-collapse: collapse; width: 100%; margin-top: 15px; }
        th, td { border: 1px solid #999; padding: 6px 10px; text-align: left; }
        th { background: #eee; }
        .erreur { color: red; }
        .bips { background: #fff3cd; padding: 10px; margin-top: 15px; }
    </style>
</head>
<body>

    <h1>Appel d'une équipe d'intervention</h1>

    <!-- FORMULAIRE : l'utilisateur choisit la période et le nombre de pompiers -->
    <form method="post">
        <label>Date :
            <!-- value="..." remet la valeur choisie après l'envoi -->
            <input type="date" name="date" value="<?= htmlspecialchars($date) ?>">
        </label>

        <label>Tranche :
            <select name="tranche">
                <!-- On crée une option par tranche -->
                <?php foreach ($tranches as $id => $nom): ?>
                    <!-- "selected" présélectionne la tranche choisie -->
                    <option value="<?= $id ?>" <?= $id === $tranche ? 'selected' : '' ?>>
                        <?= $nom ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>Nombre de pompiers :
            <input type="number" name="nb" min="1" value="<?= $nb ?>" style="width:60px">
        </label>

        <button type="submit">Appeler l'équipe</button>
    </form>

    <!-- Petit formulaire séparé : remet tous les pompiers libres -->
    <form method="post" style="margin-top:10px">
        <button type="submit" name="reset" value="1">Réinitialiser les missions</button>
    </form>

    <!-- Message d'erreur (affiché seulement s'il y en a un) -->
    <?php if ($erreur): ?>
        <p class="erreur"><?= $erreur ?></p>
    <?php endif; ?>

    <!-- RÉSULTAT (affiché seulement après un appel) -->
    <?php if ($nbAppeles !== null): ?>

        <h2><?= $nbAppeles ?> pompier(s) appelé(s) sur <?= $nb ?> demandé(s)</h2>

        <!-- Si on a appelé moins de pompiers que demandé, on prévient -->
        <?php if ($nbAppeles < $nb): ?>
            <p class="erreur">Équipe incomplète : pas assez de pompiers de garde.</p>
        <?php endif; ?>

        <!-- Les messages "Appel du bip n°..." produits par Caserne::Appeler -->
        <div class="bips"><?= $messageBips ?></div>

        <!-- Tableau : un pompier par ligne -->
        <table>
            <tr>
                <th>Pompier</th>
                <th>N° de bip</th>
                <th>Statut avant</th>
                <th>Statut après</th>
            </tr>
            <?php foreach ($lignes as $l): ?>
                <tr>
                    <td><?= htmlspecialchars($l['pompier']->GetNomComplet()) ?></td>
                    <td><?= htmlspecialchars($l['pompier']->GetNumeroBip()) ?></td>
                    <td><?= $statuts[$l['avant']] ?></td>
                    <td><?= $statuts[$l['apres']] ?></td>
                </tr>
            <?php endforeach; ?>
        </table>

    <?php endif; ?>

</body>
</html>