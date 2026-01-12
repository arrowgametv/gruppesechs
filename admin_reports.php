<?php
session_start();
include 'config.php';

// WERYFIKACJA RANGI (Tylko Management)
$management_roles = ['prezes', 'vice prezes', 'dyrektor'];
$user_id = $_SESSION['user_id'];

$stmt_user = $conn->prepare("SELECT u.*, r.role_name FROM users u JOIN roles r ON u.role_id = r.id WHERE u.id = ?");
$stmt_user->bind_param("i", $user_id);
$stmt_user->execute();
$user = $stmt_user->get_result()->fetch_assoc();

if (!in_array(mb_strtolower($user['role_name'], 'UTF-8'), $management_roles)) {
    header("Location: dashboard.php?error=no_access");
    exit;
}

// OBSŁUGA USUWANIA RAPORTU
if (isset($_GET['delete_id'])) {
    $del_id = intval($_GET['delete_id']);
    $stmt_del = $conn->prepare("DELETE FROM reports WHERE id = ?");
    $stmt_del->bind_param("i", $del_id);
    if ($stmt_del->execute()) {
        header("Location: admin_reports.php?msg=deleted");
        exit;
    }
}

// NOWE: OBSŁUGA AKCEPTACJI/ODRZUCENIA
if (isset($_GET['action']) && isset($_GET['id'])) {
    $report_id = intval($_GET['id']);
    $new_status = ($_GET['action'] == 'approve') ? 'zaakceptowany' : 'odrzucony';
    
    $stmt_status = $conn->prepare("UPDATE reports SET status = ? WHERE id = ?");
    $stmt_status->bind_param("si", $new_status, $report_id);
    $stmt_status->execute();
    header("Location: admin_reports.php");
    exit;
}

// POBIERANIE WSZYSTKICH RAPORTÓW
$sql_all = "SELECT r.*, u.first_name, u.last_name, u.badge_number, u.avatar 
            FROM reports r 
            JOIN users u ON r.user_id = u.id 
            ORDER BY r.created_at DESC";
$all_reports = $conn->query($sql_all);
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title>Zarządzanie Raportami – Gruppe Sechs</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        * { font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif !important; }
        body { background: #1a1a1a; color: white; margin: 0; padding: 0; }
        .app-container { display: flex; min-height: 100vh; }

        .sidebar {
            width: 250px; position: fixed; height: 100vh; background: #111;
            border-right: 1px solid #333; display: flex; flex-direction: column;
            box-sizing: border-box; z-index: 100;
        }

        .sidebar-header { text-align: center; padding: 30px 10px; }
        .sidebar-header img { width: 60px; height: 60px; object-fit: contain; display: block; margin: 0 auto 10px; }
        .sidebar-header span { color: #f1c40f; font-weight: bold; text-transform: uppercase; letter-spacing: 1px; font-size: 1.1rem; }

        .nav-item {
            display: block; padding: 15px 25px; color: #ccc; text-decoration: none;
            font-size: 0.9rem; transition: 0.3s; border-left: 4px solid transparent;
        }
        .nav-item:hover { background: rgba(241, 196, 15, 0.05); color: #fff; }
        .nav-item.active { color: #f1c40f; background: rgba(241, 196, 15, 0.1); border-left: 4px solid #f1c40f; font-weight: bold; }

        .main-content { flex-grow: 1; margin-left: 250px; padding: 40px; box-sizing: border-box; }

        .admin-table { 
            width: 100%; border-collapse: collapse; background: #111; 
            border-radius: 8px; overflow: hidden; border: 1px solid #333; 
        }
        
        .admin-table th { 
            background: #000; color: #f1c40f; padding: 15px; text-align: left; 
            font-size: 0.75rem; text-transform: uppercase; border-bottom: 2px solid #f1c40f; 
        }
        
        .admin-table td { padding: 15px; border-bottom: 1px solid #222; font-size: 0.85rem; vertical-align: top; color: #eee; }
        
        .badge-pill { background: #222; color: #888; padding: 2px 6px; border-radius: 4px; font-family: monospace !important; font-size: 0.7rem; }
        .type-tag { background: rgba(241, 196, 15, 0.1); color: #f1c40f; padding: 4px 8px; border-radius: 4px; font-size: 0.7rem; font-weight: bold; text-transform: uppercase; }

        /* STATUSY */
        .status-tag { padding: 4px 8px; border-radius: 4px; font-size: 0.65rem; font-weight: bold; text-transform: uppercase; display: inline-block; margin-bottom: 5px; }
        .status-pending { background: rgba(241, 196, 15, 0.2); color: #f1c40f; }
        .status-approved { background: rgba(46, 204, 113, 0.2); color: #2ecc71; }
        .status-rejected { background: rgba(231, 76, 60, 0.2); color: #e74c3c; }

        .desc-full { display: none; margin-top: 10px; padding: 10px; background: #0a0a0a; border-radius: 4px; color: #ccc; font-size: 0.8rem; line-height: 1.5; border: 1px solid #222; }
        .btn-read { color: #f1c40f; cursor: pointer; text-decoration: underline; font-size: 0.75rem; border: none; background: none; padding: 0; margin-top: 5px; }
        
        .action-btns { display: flex; gap: 5px; margin-top: 10px; }
        .btn-action { text-decoration: none; font-size: 0.7rem; padding: 5px 8px; border-radius: 4px; font-weight: bold; transition: 0.3s; border: 1px solid transparent; }
        .btn-approve { border-color: #2ecc71; color: #2ecc71; }
        .btn-approve:hover { background: #2ecc71; color: #000; }
        .btn-reject { border-color: #e67e22; color: #e67e22; }
        .btn-reject:hover { background: #e67e22; color: #000; }
        .btn-delete { border-color: #ff4d4d; color: #ff4d4d; }
        .btn-delete:hover { background: #ff4d4d; color: #fff; }
    </style>
</head>

<body>

<div class="app-container">
    <aside class="sidebar">
        <div class="sidebar-header">
            <img src="assets/images/logo.png" alt="G6 Logo">
            <span>G6 Panel</span>
        </div>
        <nav class="sidebar-nav">
            <a href="dashboard.php" class="nav-item">Dashboard</a>
            <a href="reports.php" class="nav-item">Raporty</a>
            <a href="employees.php" class="nav-item">Baza pracowników</a>
            <a href="profile.php" class="nav-item">👤 Mój Profil</a>
            <a href="admin.php" class="nav-item" style="color: #f1c40f; border-top: 1px solid #333; margin-top: 10px;">
                    🛡️ Zarządzanie G6
                    <a href="admin_reports.php" class="nav-item active" style="color: #f1c40f;">
                    🛡️ Zarządzanie Raportami
                    <a href="warehouse.php" class="nav-item" style="color: #f1c40f;">
                    📦 Magazyn
        </nav>
        <div style="margin-top: auto; padding: 20px; font-size: 0.7rem; color: #444; text-align: center;">SYSTEM STATUS: ONLINE</div>
    </aside>

    <main class="main-content">
        <header style="border-bottom: 2px solid #f1c40f; padding-bottom: 20px; margin-bottom: 30px;">
            <h1 style="margin: 0; font-size: 1.8rem; text-transform: uppercase; letter-spacing: 2px;">
                🛡️ Panel <span style="color: #f1c40f;">Zarządzania</span> Raportami
            </h1>
            <p style="color: #666; margin: 5px 0 0 0;">Zarządzaj statusem i treścią raportów jednostek.</p>
        </header>

        <table class="admin-table">
            <thead>
                <tr>
                    <th>Pracownik</th>
                    <th>Typ i Status</th>
                    <th style="width: 50%;">Treść Raportu</th>
                    <th>Czas pracy</th>
                    <th>Akcje</th>
                </tr>
            </thead>
            <tbody>
                <?php while($row = $all_reports->fetch_assoc()): 
                    $status_class = 'status-pending';
                    if($row['status'] == 'zaakceptowany') $status_class = 'status-approved';
                    if($row['status'] == 'odrzucony') $status_class = 'status-rejected';
                ?>
                <tr>
                    <td>
                        <div style="display: flex; align-items: center;">
                            <img src="<?php echo !empty($row['avatar']) ? $row['avatar'] : 'assets/images/default_avatar.png'; ?>" 
                                 style="width: 35px; height: 35px; border-radius: 50%; margin-right: 12px; border: 1px solid #333;">
                            <div>
                                <b style="font-size: 0.9rem;"><?php echo $row['first_name'] . " " . $row['last_name']; ?></b><br>
                                <span class="badge-pill">#<?php echo $row['badge_number']; ?></span>
                            </div>
                        </div>
                    </td>
                    <td>
                        <span class="status-tag <?php echo $status_class; ?>"><?php echo $row['status'] ?? 'oczekujący'; ?></span><br>
                        <span class="type-tag"><?php echo $row['report_type']; ?></span>
                    </td>
                    <td>
                        <div id="short-<?php echo $row['id']; ?>">
                            <span style="color: #aaa; font-size: 0.8rem;">
                                <?php echo htmlspecialchars(substr($row['description'], 0, 80)) . '...'; ?>
                            </span><br>
                            <button class="btn-read" onclick="toggleReport(<?php echo $row['id']; ?>)">Pokaż pełny raport</button>
                        </div>
                        <div id="full-<?php echo $row['id']; ?>" class="desc-full">
                            <?php echo nl2br(htmlspecialchars($row['description'])); ?>
                            <br>
                            <button class="btn-read" style="color: #666;" onclick="toggleReport(<?php echo $row['id']; ?>)">Zwiń</button>
                        </div>
                        <div style="color: #444; font-size: 0.7rem; margin-top: 8px;">
                            Wysłano: <?php echo date('d.m.Y H:i', strtotime($row['created_at'])); ?>
                        </div>
                    </td>
                    <td style="font-weight: bold; color: #f1c40f;"><?php echo $row['hours']; ?> min</td>
                    <td>
                        <div class="action-btns">
                            <a href="admin_reports.php?action=approve&id=<?php echo $row['id']; ?>" class="btn-action btn-approve" title="Akceptuj">✅</a>
                            <a href="admin_reports.php?action=reject&id=<?php echo $row['id']; ?>" class="btn-action btn-reject" title="Odrzuć">❌</a>
                        </div>
                        <div style="margin-top: 10px;">
                            <a href="admin_reports.php?delete_id=<?php echo $row['id']; ?>" 
                               class="btn-action btn-delete" 
                               onclick="return confirm('USUNĄĆ RAPORT NA ZAWSZE?')">USUŃ</a>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </main>
</div>

<script>
function toggleReport(id) {
    const short = document.getElementById('short-' + id);
    const full = document.getElementById('full-' + id);
    if (full.style.display === 'none' || full.style.display === '') {
        full.style.display = 'block';
        short.querySelector('span').style.display = 'none';
        short.querySelector('button').style.display = 'none';
    } else {
        full.style.display = 'none';
        short.querySelector('span').style.display = 'inline';
        short.querySelector('button').style.display = 'inline';
    }
}
</script>

</body>
</html>