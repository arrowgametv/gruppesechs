<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$message = "";

// LOGIKA: AKTUALIZACJA DANYCH I DOKUMENTÓW
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $phone = trim($_POST['phone_number']);
    $avatar_url = trim($_POST['avatar_url']);
    $doc_id = trim($_POST['doc_id']);
    $doc_dr = trim($_POST['doc_dr']);
    $doc_wp = trim($_POST['doc_wp']);
    $doc_cr = trim($_POST['doc_cr']);
    
    $stmt = $conn->prepare("UPDATE users SET phone_number=?, avatar=?, doc_id_card=?, doc_driver_license=?, doc_weapon_permit=?, doc_criminal_record=? WHERE id=?");
    $stmt->bind_param("ssssssi", $phone, $avatar_url, $doc_id, $doc_dr, $doc_wp, $doc_cr, $user_id);
    
    if ($stmt->execute()) {
        $message = "Profil i dokumentacja zostały zaktualizowane.";
        $log_stmt = $conn->prepare("INSERT INTO activity_logs (user_id, action_text) VALUES (?, 'Zaktualizowano dane profilowe i dokumenty')");
        $log_stmt->bind_param("i", $user_id);
        $log_stmt->execute();
    }
}

// POBIERANIE DANYCH
$sql = "SELECT u.*, r.role_name FROM users u JOIN roles r ON u.role_id = r.id WHERE u.id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// STAŻ
$date_joined = new DateTime($user['created_at'] ?? 'now');
$days_in_service = (new DateTime())->diff($date_joined)->format("%a");

$logs_res = $conn->query("SELECT action_text, created_at FROM activity_logs WHERE user_id = $user_id ORDER BY created_at DESC LIMIT 5");
$notes_res = $conn->query("SELECT n.*, a.first_name as af, a.last_name as al FROM employee_notes n JOIN users a ON n.admin_id = a.id WHERE n.user_id = $user_id ORDER BY n.created_at DESC");
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title>Mój Profil – Gruppe Sechs</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .profile-grid { display: grid; grid-template-columns: 350px 1fr; gap: 20px; margin-top: 20px; }
        .side-card { background: #0d0d0d; border: 1px solid #f1c40f; padding: 20px; border-radius: 4px; }
        .view-box { background: #0d0d0d; border: 1px solid #333; padding: 20px; border-radius: 4px; margin-bottom: 20px; }
        .avatar-preview { width: 100%; height: 300px; object-fit: cover; border: 2px solid #333; margin-bottom: 15px; border-radius: 4px; }
        .equipment-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 10px; }
        .eq-item { background: #151515; padding: 10px; border-radius: 4px; border: 1px solid #222; }
        .eq-item label { color: #666; font-size: 0.6rem; text-transform: uppercase; display: block; }
        .eq-item b { color: #fff; font-size: 0.8rem; }
        .doc-input-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-top: 10px; }
        .input-group label { display: block; color: #f1c40f; font-size: 0.75rem; margin-bottom: 4px; }
        .input-group input { width: 100%; background: #1a1a1a; border: 1px solid #444; color: #fff; padding: 8px; border-radius: 4px; }
        .btn-save { background: #f1c40f; color: #000; border: none; padding: 12px; font-weight: bold; cursor: pointer; width: 100%; border-radius: 4px; margin-top: 15px; transition: 0.3s; }
        .btn-save:hover { background: #d4ac0d; }
    </style>
</head>
<body>
<div class="app-container">
    <aside class="sidebar">
        <div class="sidebar-header"><img src="assets/images/logo.png" alt="G6"><span>G6 Panel</span></div>
        <nav class="sidebar-nav">
            <a href="dashboard.php" class="nav-item">Dashboard</a>
            <a href="reports.php" class="nav-item">Raporty</a>
            <a href="employees.php" class="nav-item">Baza pracowników</a>
            <a href="profile.php" class="nav-item active">👤 Mój Profil</a>
            
        </nav>
    </aside>

    <main class="main-content">
        <header class="topbar"><h1>Profil: <?php echo htmlspecialchars($user['first_name'].' '.$user['last_name']); ?></h1></header>
        
        <section class="content-wrapper">
            <?php if($message): ?>
                <div style="background: rgba(46,204,113,0.1); color:#2ecc71; padding:10px; border:1px solid #2ecc71; margin-bottom:15px;"><?php echo $message; ?></div>
            <?php endif; ?>

            <div class="profile-grid">
                <div class="side-card">
                    <img src="<?php echo !empty($user['avatar']) ? htmlspecialchars($user['avatar']) : 'assets/images/default_avatar.png'; ?>" class="avatar-preview">
                    <div style="text-align:center; margin-bottom:20px;">
                        <span style="color:#f1c40f; font-size:1.5rem; font-weight:bold;"><?php echo $days_in_service; ?> DNI</span><br>
                        <small style="color:#666;">STAŻU W G6</small>
                    </div>
                    
                    <form method="POST">
                        <div class="input-group"><label>Avatar URL</label><input type="text" name="avatar_url" value="<?php echo htmlspecialchars($user['avatar']); ?>"></div>
                        <div class="input-group"><label>Telefon</label><input type="text" name="phone_number" value="<?php echo htmlspecialchars($user['phone_number']); ?>"></div>
                        
                        <h4 style="color:#3498db; margin: 20px 0 10px 0; border-bottom: 1px solid #333; padding-bottom: 5px;">DOKUMENTY (LINKI)</h4>
                        <div class="input-group"><label>Dowód Osobisty</label><input type="text" name="doc_id" value="<?php echo htmlspecialchars($user['doc_id_card']); ?>"></div>
                        <div class="input-group"><label>Prawo Jazdy</label><input type="text" name="doc_dr" value="<?php echo htmlspecialchars($user['doc_driver_license']); ?>"></div>
                        <div class="input-group"><label>Pozwolenie na broń</label><input type="text" name="doc_wp" value="<?php echo htmlspecialchars($user['doc_weapon_permit']); ?>"></div>
                        <div class="input-group"><label>Niekaralność</label><input type="text" name="doc_cr" value="<?php echo htmlspecialchars($user['doc_criminal_record']); ?>"></div>
                        
                        <button type="submit" name="update_profile" class="btn-save">ZAPISZ WSZYSTKO</button>
                    </form>
                </div>

                <div class="main-column">
                    <div class="view-box" style="border-left: 4px solid #f1c40f;">
                        <h3 style="color:#f1c40f; font-size:0.9rem; margin-bottom:15px;">🛡️ PRZYPISANE WYPOSAŻENIE ŚPB</h3>
                        <div class="equipment-grid">
                            <div class="eq-item"><label>Pałka</label><b><?php echo htmlspecialchars($user['equipment_palka'] ?: 'Brak'); ?></b></div>
                            <div class="eq-item"><label>Kajdanki</label><b><?php echo htmlspecialchars($user['equipment_kajdanki'] ?: 'Brak'); ?></b></div>
                            <div class="eq-item"><label>Broń</label><b><?php echo htmlspecialchars($user['equipment_weapon'] ?: 'Brak'); ?></b></div>
                            <div class="eq-item"><label>Taser</label><b><?php echo htmlspecialchars($user['equipment_tazer'] ?: 'Brak'); ?></b></div>
                            <div class="eq-item"><label>Kartridże</label><b><?php echo htmlspecialchars($user['equipment_kadridz'] ?: 'Brak'); ?></b></div>
                        </div>
                    </div>

                    <div class="view-box">
                        <h3>Historia i Notatki służbowe</h3>
                        <?php while($n = $notes_res->fetch_assoc()): ?>
                            <div style="background:#111; padding:15px; border-left:3px solid #f1c40f; margin-bottom:10px;">
                                <small style="color:#666;"><?php echo $n['created_at']; ?> | Przez: <?php echo $n['af'].' '.$n['al']; ?></small>
                                <p style="margin-top:5px; color:#ddd;"><?php echo nl2br(htmlspecialchars($n['content'])); ?></p>
                            </div>
                        <?php endwhile; ?>
                    </div>
                </div>
            </div>
        </section>
    </main>
</div>
</body>
</html>