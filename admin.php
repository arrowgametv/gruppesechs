<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit; }

// Weryfikacja uprawnień
$user_id = $_SESSION['user_id'];
$current_user = $conn->query("SELECT u.*, r.role_name FROM users u JOIN roles r ON u.role_id = r.id WHERE u.id = $user_id")->fetch_assoc();
$allowed_roles = ['prezes', 'vice prezes', 'dyrektor'];
if (!in_array(mb_strtolower($current_user['role_name'], 'UTF-8'), $allowed_roles)) { header("Location: dashboard.php"); exit; }

// LOGIKA: AKTUALIZACJA EKWIPUNKU
if (isset($_POST['update_equipment'])) {
    $t_id = $_POST['u_id'];
    $stmt = $conn->prepare("UPDATE users SET equipment_palka=?, equipment_kajdanki=?, equipment_weapon=?, equipment_tazer=?, equipment_kadridz=? WHERE id=?");
    $stmt->bind_param("sssssi", $_POST['eq_palka'], $_POST['eq_kajdanki'], $_POST['eq_weapon'], $_POST['eq_tazer'], $_POST['eq_kadridz'], $t_id);
    $stmt->execute();
}

// LOGIKA: ZMIANA RANGI
if (isset($_POST['update_role'])) {
    $stmt = $conn->prepare("UPDATE users SET role_id = ? WHERE id = ?");
    $stmt->bind_param("ii", $_POST['new_role'], $_POST['u_id']);
    $stmt->execute();
}

// LOGIKA: ZWOLNIENIE
if (isset($_POST['delete_user'])) {
    $del_id = $_POST['delete_user'];
    if ($del_id != $user_id) $conn->query("DELETE FROM users WHERE id = $del_id");
}

$users_list = $conn->query("SELECT u.*, r.role_name, r.id as role_id FROM users u JOIN roles r ON u.role_id = r.id ORDER BY r.id ASC");
$all_roles = $conn->query("SELECT * FROM roles ORDER BY id ASC")->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title>Zarządzanie G6</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .admin-table { width: 100%; border-collapse: collapse; background: #0d0d0d; border: 1px solid #f1c40f; font-size: 0.8rem; }
        .admin-table th { background: #f1c40f; color: #000; padding: 10px; text-transform: uppercase; }
        .admin-table td { padding: 8px; border-bottom: 1px solid #222; text-align: center; color: #eee; vertical-align: middle; }
        .eq-input { background: #000; border: 1px solid #333; color: #fff; width: 70px; padding: 4px; text-align: center; border-radius: 3px; }
        
        .btn-kartoteka { background: #2980b9; color: white; padding: 5px 8px; border-radius: 4px; text-decoration: none; font-weight: bold; transition: 0.3s; font-size: 0.7rem; }
        .btn-kartoteka:hover { background: #3498db; }
        
        .doc-badge { padding: 2px 4px; border-radius: 3px; font-size: 0.65rem; text-decoration: none; font-weight: bold; transition: 0.2s; }
        .doc-active { background: #3498db; color: white; cursor: pointer; }
        .doc-active:hover { background: #2980b9; transform: scale(1.1); }
        .doc-none { background: #222; color: #444; cursor: default; }

        .btn-back { text-decoration: none; background: #f1c40f; color: #000; padding: 8px 15px; border-radius: 4px; font-weight: bold; font-size: 0.75rem; transition: 0.3s; }
        .btn-back:hover { background: #fff; }
    </style>
</head>
<body>
<div class="app-container">
    <main class="main-content" style="margin-left:0; width:100%;">
        <div class="admin-container" style="padding:20px;">
            
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 2px solid #f1c40f; padding-bottom: 15px;">
                <h2 style="color:#f1c40f; margin: 0;">🛡️ ZARZĄDZANIE GRUPPE SECHS</h2>
                <a href="dashboard.php" class="btn-back">🏠 POWRÓT</a>
            </div>

            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Pracownik</th>
                        <th>Ranga</th>
                        <th>Profil</th>
                        <th>Dokumenty</th>
                        <th>Pałka</th>
                        <th>Kajdanki</th>
                        <th>Broń</th>
                        <th>Taser</th>
                        <th>Kart.</th>
                        <th>Zapis</th>
                        <th>Akcje</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = $users_list->fetch_assoc()): ?>
                    <tr>
                        <form method="POST">
                            <input type="hidden" name="u_id" value="<?php echo $row['id']; ?>">
                            <td style="text-align:left;"><b>[<?php echo $row['badge_number']; ?>] <?php echo htmlspecialchars($row['first_name'].' '.$row['last_name']); ?></b></td>
                            <td>
                                <select name="new_role" onchange="this.form.submit()" style="background:#1a1a1a; color:#fff; border:1px solid #444; padding: 2px; border-radius: 3px;">
                                    <?php foreach($all_roles as $role): ?>
                                        <option value="<?php echo $role['id']; ?>" <?php echo ($role['id'] == $row['role_id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($role['role_name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <input type="hidden" name="update_role" value="1">
                            </td>
                            <td><a href="employee_details.php?id=<?php echo $row['id']; ?>" class="btn-kartoteka">📂 KARTOTEKA</a></td>
                            <td>
                                <div style="display:flex; gap:3px; justify-content:center;">
                                    <?php 
                                    $d = ['ID'=>$row['doc_id_card'], 'DR'=>$row['doc_driver_license'], 'WP'=>$row['doc_weapon_permit'], 'CR'=>$row['doc_criminal_record']];
                                    foreach($d as $k=>$v) {
                                        if(!empty($v)) {
                                            echo "<a href='".htmlspecialchars($v)."' target='_blank' class='doc-badge doc-active' title='Kliknij, aby zobaczyć'>$k</a>";
                                        } else {
                                            echo "<span class='doc-badge doc-none' title='Brak dokumentu'>$k</span>";
                                        }
                                    }
                                    ?>
                                </div>
                            </td>
                            <td><input type="text" name="eq_palka" class="eq-input" value="<?php echo htmlspecialchars($row['equipment_palka']); ?>"></td>
                            <td><input type="text" name="eq_kajdanki" class="eq-input" value="<?php echo htmlspecialchars($row['equipment_kajdanki']); ?>"></td>
                            <td><input type="text" name="eq_weapon" class="eq-input" value="<?php echo htmlspecialchars($row['equipment_weapon']); ?>"></td>
                            <td><input type="text" name="eq_tazer" class="eq-input" value="<?php echo htmlspecialchars($row['equipment_tazer']); ?>"></td>
                            <td><input type="text" name="eq_kadridz" class="eq-input" value="<?php echo htmlspecialchars($row['equipment_kadridz']); ?>"></td>
                            <td><button type="submit" name="update_equipment" style="background:#27ae60; color:#fff; border:none; padding:5px 10px; cursor:pointer; border-radius:3px; font-weight:bold;">ZAPISZ</button></td>
                        </form>
                        <td>
                            <?php if($row['id'] != $user_id): ?>
                                <form method="POST" onsubmit="return confirm('Czy na pewno chcesz zwolnić tego pracownika?');">
                                    <button type="submit" name="delete_user" value="<?php echo $row['id']; ?>" style="background:#c0392b; color:#fff; border:none; padding:5px 8px; cursor:pointer; border-radius:3px; font-size: 0.7rem;">ZWOLNIJ</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>
</body>
</html>