<?php
// Safe DB table manager — lists tables and allows admin to drop selected tables
// Usage: open in browser as an admin: http://localhost/web1/manage_tables.php

require_once 'connection.php';
include 'header.php';

if (!isAdmin()) {
    echo "<div style='padding:2rem'>Access denied. Admins only.</div>";
    include 'footer.php';
    exit();
}

// Simple CSRF token
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['manage_tables_token'])) {
    $_SESSION['manage_tables_token'] = bin2hex(random_bytes(16));
}
$token = $_SESSION['manage_tables_token'];

$dbName = mysqli_real_escape_string($conn, DB_NAME);
$tables = [];
$res = mysqli_query($conn, "SELECT TABLE_NAME FROM information_schema.tables WHERE table_schema = '$dbName' ORDER BY TABLE_NAME");
if ($res) {
    while ($r = mysqli_fetch_assoc($res)) {
        $tables[] = $r['TABLE_NAME'];
    }
}

$messages = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['token']) || $_POST['token'] !== $token) {
        $messages[] = ['type' => 'error', 'text' => 'Invalid token. Action aborted.'];
    } else {
        $toDrop = $_POST['tables'] ?? [];
        if (empty($toDrop)) {
            $messages[] = ['type' => 'warning', 'text' => 'No tables selected.'];
        } else {
            foreach ($toDrop as $t) {
                // allow only alphanumeric, underscore characters in table names
                if (!preg_match('/^[A-Za-z0-9_]+$/', $t)) {
                    $messages[] = ['type' => 'error', 'text' => "Skipped invalid table name: $t"];
                    continue;
                }
                // prevent dropping critical tables optionally — you can edit this list
                $protected = ['users','admins','roles','user_roles'];
                if (in_array($t, $protected)) {
                    $messages[] = ['type' => 'error', 'text' => "Protected table skipped: $t"];
                    continue;
                }
                $dropSql = "DROP TABLE IF EXISTS `" . mysqli_real_escape_string($conn, $t) . "`";
                if (mysqli_query($conn, $dropSql)) {
                    $messages[] = ['type' => 'success', 'text' => "Dropped: $t"];
                } else {
                    $messages[] = ['type' => 'error', 'text' => "Failed to drop $t: " . mysqli_error($conn)];
                }
            }
            // refresh table list
            $tables = [];
            $res2 = mysqli_query($conn, "SELECT TABLE_NAME FROM information_schema.tables WHERE table_schema = '$dbName' ORDER BY TABLE_NAME");
            if ($res2) while ($r = mysqli_fetch_assoc($res2)) $tables[] = $r['TABLE_NAME'];
        }
    }
}

?>
<div style="max-width:1100px;margin:2rem auto;padding:1rem;">
    <h2>Manage Database Tables (<?php echo htmlspecialchars(DB_NAME); ?>)</h2>
    <p style="color:#666">Select tables to drop. Protected tables (users, admins, roles, user_roles) are skipped by default.</p>

    <?php foreach ($messages as $m): ?>
        <div style="padding:0.6rem;border-radius:6px;margin:0.5rem 0;<?php echo $m['type']==='success'?'background:#e6ffed;color:#164a1a;':($m['type']==='warning'?'background:#fff6e6;color:#664400;':'background:#ffe6e6;color:#661a1a;'); ?>">
            <?php echo htmlspecialchars($m['text']); ?>
        </div>
    <?php endforeach; ?>

    <form method="post">
        <input type="hidden" name="token" value="<?php echo $token; ?>">
        <table style="width:100%;border-collapse:collapse;margin-top:1rem;">
            <thead>
                <tr style="text-align:left;border-bottom:1px solid #ddd;"><th style="padding:8px;"><input type="checkbox" id="checkAll"></th><th>Name</th><th style="text-align:right">Rows</th></tr>
            </thead>
            <tbody>
                <?php if (empty($tables)): ?>
                    <tr><td colspan="3" style="padding:12px;color:#666">No tables found in database.</td></tr>
                <?php else: ?>
                    <?php foreach ($tables as $t):
                        $rowCount = '-';
                        $countRes = mysqli_query($conn, "SELECT COUNT(*) AS c FROM `" . mysqli_real_escape_string($conn, $t) . "`");
                        if ($countRes) {
                            $cRow = mysqli_fetch_assoc($countRes);
                            $rowCount = number_format($cRow['c']);
                        }
                    ?>
                    <tr style="border-bottom:1px solid #f1f1f1;">
                        <td style="padding:8px;"><input type="checkbox" name="tables[]" value="<?php echo htmlspecialchars($t); ?>"></td>
                        <td style="padding:8px;"><code><?php echo htmlspecialchars($t); ?></code></td>
                        <td style="padding:8px;text-align:right;"><?php echo $rowCount; ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>

        <div style="margin-top:1rem;display:flex;gap:8px;">
            <button type="submit" style="background:#c0392b;color:#fff;border:none;padding:10px 14px;border-radius:6px;">Drop Selected Tables</button>
            <button type="button" onclick="location.reload()" style="padding:10px 14px;border-radius:6px;">Refresh</button>
        </div>
    </form>
</div>

<script>
document.getElementById('checkAll').addEventListener('change', function(){
    document.querySelectorAll('input[name="tables[]"]').forEach(cb => cb.checked = this.checked);
});
</script>

<?php include 'footer.php'; ?>

<?php
// End of file
?>
