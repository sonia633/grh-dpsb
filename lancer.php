<?php
// ============================================================
// Page de lancement / vérification — GRH DPSB
// Vérifie qu'Apache + MySQL + la base 'prj' fonctionnent,
// puis propose d'ouvrir l'application.
// ============================================================
require_once 'config/db.php';

$checks = [];
$okGlobal = true;

// 1) Connexion MySQL + base prj
try {
    $pdo = getDB();
    $checks[] = ['Connexion MySQL (base "' . DB_NAME . '")', true, 'Connectée'];
} catch (Throwable $e) {
    $checks[] = ['Connexion MySQL', false, $e->getMessage()];
    $okGlobal = false;
    $pdo = null;
}

// 2) Tables clés + comptages
if ($pdo) {
    foreach ([
        'employes'     => 'Employés',
        'utilisateurs' => 'Comptes utilisateurs',
        'conges'       => 'Congés',
    ] as $table => $label) {
        try {
            $n = $pdo->query("SELECT COUNT(*) FROM `$table`")->fetchColumn();
            $checks[] = ["Table « $label »", true, "$n enregistrement(s)"];
        } catch (Throwable $e) {
            $checks[] = ["Table « $label »", false, 'Introuvable'];
            $okGlobal = false;
        }
    }
    // Comptes par rôle
    try {
        $emp = $pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE role='employe'")->fetchColumn();
        $checks[] = ['Comptes employés', true, "$emp compte(s)"];
    } catch (Throwable $e) { /* ignore */ }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>GRH DPSB — Lancement</title>
<style>
    * { box-sizing: border-box; }
    body { font-family: 'Segoe UI', Arial, sans-serif; margin:0; min-height:100vh;
           display:flex; align-items:center; justify-content:center;
           background:linear-gradient(135deg,#5b3fb5,#3b2a78); padding:20px; }
    .card { background:#fff; border-radius:16px; max-width:560px; width:100%;
            box-shadow:0 20px 60px rgba(0,0,0,.3); overflow:hidden; }
    .head { background:#5b3fb5; color:#fff; padding:24px 28px; }
    .head h1 { margin:0; font-size:22px; }
    .head p { margin:6px 0 0; opacity:.85; font-size:14px; }
    .body { padding:24px 28px; }
    .status { font-size:16px; font-weight:700; padding:12px 16px; border-radius:10px; margin-bottom:18px; }
    .ok  { background:#d1e7dd; color:#0a3622; }
    .ko  { background:#f8d7da; color:#842029; }
    table { width:100%; border-collapse:collapse; font-size:14px; }
    td { padding:9px 6px; border-bottom:1px solid #eee; }
    .b  { font-weight:600; }
    .pill { float:right; font-size:12.5px; color:#555; }
    .tick { color:#0a8a3a; font-weight:700; }
    .cross{ color:#c0392b; font-weight:700; }
    .btn { display:block; text-align:center; margin-top:22px; background:#5b3fb5; color:#fff;
           text-decoration:none; padding:14px; border-radius:10px; font-weight:700; font-size:16px; }
    .btn:hover { background:#4a318f; }
    .muted { color:#888; font-size:12.5px; text-align:center; margin-top:14px; }
</style>
</head>
<body>
<div class="card">
    <div class="head">
        <h1>👔 GRH DPSB — Gestion du Personnel</h1>
        <p>Vérification du serveur et de la base de données</p>
    </div>
    <div class="body">
        <?php if ($okGlobal): ?>
            <div class="status ok">✅ Tout est opérationnel — l'application est prête.</div>
        <?php else: ?>
            <div class="status ko">⚠️ Un problème a été détecté (voir ci-dessous). Vérifiez que WAMP est vert et que la base « <?= DB_NAME ?> » est importée.</div>
        <?php endif; ?>

        <table>
            <?php foreach ($checks as [$label, $ok, $info]): ?>
            <tr>
                <td class="b"><?= $ok ? '<span class="tick">✔</span>' : '<span class="cross">✗</span>' ?> <?= htmlspecialchars($label) ?>
                    <span class="pill"><?= htmlspecialchars($info) ?></span>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>

        <?php if ($okGlobal): ?>
            <a class="btn" href="index.html">🚀 Ouvrir l'application</a>
        <?php else: ?>
            <a class="btn" href="lancer.php">🔄 Réessayer</a>
        <?php endif; ?>

        <div class="muted">
            Base : <?= DB_NAME ?> &nbsp;•&nbsp; Hôte : <?= DB_HOST ?> &nbsp;•&nbsp; Utilisateur : <?= DB_USER ?>
        </div>
    </div>
</div>
</body>
</html>
