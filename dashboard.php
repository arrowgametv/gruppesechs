<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$pwc_error = "";

// 1. POBIERANIE DANYCH UŻYTKOWNIKA I RANGI
$sql = "SELECT u.first_name, u.last_name, u.badge_number, u.avatar, u.is_pwc, r.role_name
        FROM users u
        JOIN roles r ON u.role_id = r.id
        WHERE u.id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// Pobieramy wszystkich pracowników, sortując od najwyższej rangi
$sql_all = "SELECT u.first_name, u.last_name, u.avatar, u.badge_number, u.phone_number, r.role_name
            FROM users u 
            JOIN roles r ON u.role_id = r.id 
            ORDER BY r.id DESC";
$employees_res = $conn->query($sql_all);

// Status z bazy danych (bezpieczniejszy niż sesja)
$current_status = isset($_SESSION['current_status']) ? $_SESSION['current_status'] : 'off_duty';
$avatar = !empty($user['avatar']) ? $user['avatar'] : "assets/images/default_avatar.png";

// 2. LOGIKA STATUSU SŁUŻBY (POPRAWIONA)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['duty_status'])) {
    $new_status = $_POST['duty_status'];
    $_SESSION['current_status'] = $new_status;
    
    // Jeśli koniec służby (off_duty), automatycznie zabierz PWC
    $pwc_off_query = ($new_status == 'off_duty') ? ", is_pwc = 0" : "";
    
    $sql_update = "UPDATE users SET status = ? $pwc_off_query WHERE id = ?";
    $stmt_update = $conn->prepare($sql_update);
    $stmt_update->bind_param("si", $new_status, $user_id);
    
    if ($stmt_update->execute()) {
        // --- LOGOWANIE AKTYWNOŚCI ---
        $status_names = [
            'on_duty' => 'Wejście na służbę',
            'break' => 'Rozpoczęcie przerwy',
            'off_duty' => 'Zakończenie służby'
        ];
        $action_text = $status_names[$new_status] ?? "Zmiana statusu na: " . $new_status;
        
        $log_stmt = $conn->prepare("INSERT INTO activity_logs (user_id, action_text) VALUES (?, ?)");
        if ($log_stmt) {
            $log_stmt->bind_param("is", $user_id, $action_text);
            $log_stmt->execute();
        }
    }
    header("Location: dashboard.php"); 
    exit;
}

// 3. LOGIKA PRZEJMOWANIA PWC
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['take_pwc'])) {
    if (mb_strtolower($user['role_name'], 'UTF-8') === 'kursant') {
        $pwc_error = "Kursant nie może przejąć funkcji PWC.";
    } else {
        $conn->query("UPDATE users SET is_pwc = 0");
        $sql_pwc = "UPDATE users SET is_pwc = 1 WHERE id = ? AND status IN ('on_duty', 'break')";
        $stmt_pwc = $conn->prepare($sql_pwc);
        $stmt_pwc->bind_param("i", $user_id);
        
        if ($stmt_pwc->execute()) {
            $log_stmt = $conn->prepare("INSERT INTO activity_logs (user_id, action_text) VALUES (?, 'Przejęcie funkcji PWC')");
            $log_stmt->bind_param("i", $user_id);
            $log_stmt->execute();
        }
        header("Location: dashboard.php"); 
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title>Dashboard – Gruppe Sechs</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<div class="app-container">
    <aside class="sidebar">
        <div class="sidebar-header">
            <img src="assets/images/logo.png" alt="G6 Logo">
            <span>G6 Panel</span>
        </div>
        <nav class="sidebar-nav">
            <a href="dashboard.php" class="nav-item active">Dashboard</a>
            <a href="reports.php" class="nav-item">Raporty</a>
            <a href="employees.php" class="nav-item">Baza pracowników</a>
            <a href="profile.php" class="nav-item">👤 Mój Profil</a>
            <?php 
            $management_roles = ['prezes', 'vice prezes', 'dyrektor'];
            $user_role_lower = mb_strtolower($user['role_name'], 'UTF-8');
            if (in_array($user_role_lower, $management_roles)): 
            ?>
                <a href="admin.php" class="nav-item" style="color: #f1c40f; border-top: 1px solid #333; margin-top: 10px;">
                    🛡️ Zarządzanie G6
                    <a href="admin_reports.php" class="nav-item" style="color: #f1c40f;">
                    🛡️ Zarządzanie Raportami
                    <a href="warehouse.php" class="nav-item" style="color: #f1c40f;">
                    📦 Magazyn
                </a>
            <?php endif; ?>
        </nav>
        <div class="sidebar-footer"><p>SYSTEM STATUS: ONLINE</p></div>
    </aside>

    <main class="main-content">
        <header class="topbar">
            <div class="topbar-left"><h1>Panel Kontrolny</h1></div>
            <div class="topbar-right"><a href="logout.php" class="logout-top-btn">Wyloguj się</a></div>
        </header>

        <section class="content-wrapper">
            <div class="dashboard-grid">
                
                <div class="dashboard-column-left">
                    <div class="status-panel">
                        <h3>Zarządzanie statusem</h3>
                        <div class="status-buttons">
                            <form method="POST">
                                <button type="submit" name="duty_status" value="on_duty" class="btn-status btn-green <?php echo $current_status == 'on_duty' ? 'active-btn' : ''; ?>">Służba</button>
                                <button type="submit" name="duty_status" value="break" class="btn-status btn-yellow <?php echo $current_status == 'break' ? 'active-btn' : ''; ?>">Przerwa</button>
                                <button type="submit" name="duty_status" value="off_duty" class="btn-status btn-grey <?php echo $current_status == 'off_duty' ? 'active-btn' : ''; ?>">Koniec</button>
                            </form>
                        </div>

                        <div style="margin-top: 20px;">
                            <?php if($pwc_error): ?>
                                <div class="pwc-denied-msg" style="color: #e74c3c; font-size: 0.8rem; margin-bottom: 10px;"><?php echo $pwc_error; ?></div>
                            <?php endif; ?>
                            <form method="POST">
                                <button type="submit" name="take_pwc" class="pwc-btn <?php echo ($user['is_pwc']) ? 'pwc-active' : ''; ?>">
                                    <?php echo ($user['is_pwc']) ? '🛡️ JESTEŚ PWC' : 'PRZEJMIJ PWC'; ?>
                                </button>
                            </form>
                        </div>
                    </div>

                    <div class="employee-card">
                        <div class="avatar-id"><img src="<?php echo htmlspecialchars($avatar); ?>" alt="Avatar" onerror="this.src='assets/images/default_avatar.png';"></div>
                        <h2 class="employee-name">
                            <span class="status-dot status-<?php echo $current_status; ?>"></span>
                            <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>
                        </h2>
                        <div class="employee-info">
                            <p><span>Ranga:</span> <?php echo htmlspecialchars($user['role_name']); ?></p>
                            <p><span>Odznaka:</span> <?php echo htmlspecialchars($user['badge_number']); ?></p>
                        </div>
                    </div>
                </div>

                <div class="dashboard-column-right">
                    <div id="g6-unit-box" class="online-staff-panel">
                        <div class="panel-header">
                            <h3>Jednostki na służbie</h3>
                            <span class="count-badge" id="online-count">0</span>
                        </div>
                        <div class="staff-list" id="dynamic-staff-list">
                            <p class="empty-msg">Ładowanie jednostek...</p>
                        </div>
                    </div>
                </div>

            </div>

            <div class="radio-codes-section">
                <div class="codes-panel">
                    <div class="panel-header">
                        <h3>Systemowe kody radiowe i procedury</h3>
                    </div>
                    <div class="codes-grid">
                        <div class="code-column">
                            <h4>Kody numeryczne</h4>
                            <ul>
                                <li><span>10-0</span> Do wszystkich jednostek</li>
                                <li><span>10-3</span> Cisza</li>
                                <li><span>10-4</span> Potwierdzam</li>
                                <li><span>10-5</span> Odmowa</li>
                                <li><span>10-9</span> Powtórz komunikat</li>
                                <li><span>10-20</span> Podaj lokalizacje</li>
                                <li><span>10-22</span> Anuluj poprzednie polecenie</li>
                                <li><span>10-23</span> Na miejscu</li>
                                <li><span>10-30</span> Zdarzenie / podejrzana aktywnosc</li>
                                <li><span>10-31</span> Zatrzymanie osoby</li>
                                <li><span>10-32</span> Osoba uzbrojona</li>
                                <li><span>10-41</span> Rozpoczynam zamiane</li>
                                <li><span>10-42</span> Kończę zmianę</li>
                                <li><span>10-50</span> Kolizja</li>
                                <li><span>10-76</span> Udaje się do celu</li>
                                <li><span>10-80</span> Pościg</li>
                                <li><span>10-81</span> Potrzebne wsparcie</li>
                            </ul>
                        </div>
                        <div class="code-column">
                            <h4>Statusy</h4>
                            <ul>
                                <li><span class="status-id">S0</span> Wolny / do dyspozycji</li>
                                <li><span class="status-id">S1</span> Przerwa</li>
                                <li><span class="status-id">S3</span> Patrol / obsługa obiektu</li>
                                <li><span class="status-id">S5</span> Interwencja w toku</li>
                                <li><span class="status-id">S6</span> Interwencja zakończona</li>
                            </ul>
                        </div>
                        <div class="code-column">
                            <h4>Kody alarmowe</h4>
                            <ul class="alarm-codes">
                                <li class="c-green">Kod Zielony – Opanowana</li>
                                <li class="c-yellow">Kod Żółty – Zagrożenie</li>
                                <li class="c-red">Kod Czerwony – Wsparcie!</li>
                                <li class="c-black">Kod Czarny – Napad</li>
                                <li class="c-white">Kod Biały – Ewakuacja</li>
                                <li><strong>Kod 6</strong> – Na bazę</li>
                                <li class="c-red"><strong>Shots Fired</strong> – Strzały</li>
                            </ul>
                        </div>
                        <div class="code-column">
                            <h4>Radio</h4>
                            <ul class="freq-list">
                                <li><span>CH 0</span> 35</li>
                                <li><span>CH 1</span> 91</li>
                                <li><span>CH 2</span> 52</li>
                                <li><span>CH 3</span> 18</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>
</div>

<script>
function updateOnlineUnits() {
    fetch('get_online_units.php')
        .then(response => response.json())
        .then(data => {
            document.getElementById('online-count').innerText = data.count;
            document.getElementById('dynamic-staff-list').innerHTML = data.html;
        })
        .catch(err => console.error("Błąd odświeżania:", err));
}
setInterval(updateOnlineUnits, 5000);
updateOnlineUnits();
</script>
</body>
</html>