<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit; }
$user_id = $_SESSION['user_id'];

// 1. POBIERANIE DANYCH UŻYTKOWNIKA
$stmt = $conn->prepare("SELECT u.*, r.role_name FROM users u JOIN roles r ON u.role_id = r.id WHERE u.id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// 2. OBSŁUGA WYSYŁANIA RAPORTU
$success_msg = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_report'])) {
    $type = $_POST['report_type'];
    $desc = trim($_POST['description']);
    
    // OBLICZANIE MINUT Z GODZIN
    $start = strtotime($_POST['time_from']);
    $end = strtotime($_POST['time_to']);
    
    if ($end < $start) {
        $end += 86400; // Obsługa przejścia przez północ
    }
    
    $hours = round(abs($end - $start) / 60);

    if (!empty($desc)) {
        $stmt_ins = $conn->prepare("INSERT INTO reports (user_id, report_type, hours, description) VALUES (?, ?, ?, ?)");
        $stmt_ins->bind_param("isis", $user_id, $type, $hours, $desc);
        if ($stmt_ins->execute()) {
            $success_msg = "Raport został pomyślnie wysłany!";
        }
    }
}

// 3. POBIERANIE RAPORTÓW UŻYTKOWNIKA
$my_reports = $conn->query("SELECT * FROM reports WHERE user_id = $user_id ORDER BY created_at DESC LIMIT 10");
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title>Raporty – Gruppe Sechs</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        /* ABSOLUTNE WYMUSZENIE CZCIONKI DLA WSZYSTKICH ELEMENTÓW */
        * {
            font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif !important;
        }

        body { 
            background: #1a1a1a; 
            color: white; 
            margin: 0; 
            padding: 0; 
            -webkit-font-smoothing: antialiased;
        }

        .app-container { display: flex; min-height: 100vh; }
        
        .sidebar {
            width: 250px;
            position: fixed;
            height: 100vh;
            background: #111;
            border-right: 1px solid #333;
            display: flex;
            flex-direction: column;
            box-sizing: border-box;
        }

        .sidebar-header {
            text-align: center;
            padding: 30px 10px;
        }

        .sidebar-header img {
            width: 60px;
            height: 60px;
            object-fit: contain;
            display: block;
            margin: 0 auto 10px;
        }

        .sidebar-header span {
            color: #f1c40f;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-size: 1.1rem;
        }

        .nav-item {
            display: block;
            padding: 15px 25px;
            color: #ccc;
            text-decoration: none;
            font-size: 0.9rem;
            transition: 0.3s;
            border-left: 4px solid transparent;
        }

        .nav-item:hover {
            background: rgba(241, 196, 15, 0.05);
            color: #fff;
        }

        .nav-item.active {
            color: #f1c40f;
            background: rgba(241, 196, 15, 0.1);
            border-left: 4px solid #f1c40f;
            font-weight: bold;
        }

        .main-content { 
            flex-grow: 1; 
            margin-left: 250px; 
            padding: 40px; 
            box-sizing: border-box; 
        }

        .reports-grid { display: grid; grid-template-columns: 400px 1fr; gap: 30px; margin-top: 20px; }
        
        .report-form-card { 
            background: #111; 
            border: 1px solid #333; 
            padding: 25px; 
            border-radius: 8px; 
        }

        .form-group label { 
            display: block; 
            color: #f1c40f; 
            font-size: 0.75rem; 
            text-transform: uppercase; 
            margin-bottom: 8px; 
            font-weight: 600;
        }

        .form-control { 
            width: 100%; 
            background: #0d0d0d; 
            border: 1px solid #333; 
            color: white; 
            padding: 12px; 
            border-radius: 4px; 
            box-sizing: border-box; 
            margin-bottom: 15px;
            font-size: 0.9rem;
        }

        .form-control:focus { border-color: #f1c40f; outline: none; }
        
        .btn-submit { 
            background: #f1c40f; 
            color: #000; 
            border: none; 
            padding: 14px; 
            width: 100%; 
            font-weight: bold; 
            border-radius: 4px; 
            cursor: pointer; 
            text-transform: uppercase; 
            transition: 0.3s; 
            font-size: 0.85rem;
        }

        .report-item { 
            background: #111; 
            border: 1px solid #222; 
            padding: 20px; 
            margin-bottom: 15px; 
            border-radius: 6px; 
            border-left: 4px solid #f1c40f; 
        }

        .report-header { 
            display: flex; 
            justify-content: space-between; 
            margin-bottom: 12px;
        }

        .report-header span {
            font-size: 0.8rem;
            color: #666;
            font-weight: 600;
        }

        .report-type { 
            background: #222; 
            color: #f1c40f; 
            padding: 3px 10px; 
            border-radius: 4px; 
            font-size: 0.7rem; 
            text-transform: uppercase;
        }
        
        .scroll-area { max-height: calc(100vh - 250px); overflow-y: auto; padding-right: 10px; }
        
        /* Styl dla kontenera godzin */
        .time-inputs { display: flex; gap: 10px; }
        .time-inputs div { flex: 1; }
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
            <a href="reports.php" class="nav-item active">Raporty</a>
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
        
        <div style="margin-top: auto; padding: 20px; font-size: 0.7rem; color: #444; text-align: center;">
            SYSTEM STATUS: ONLINE
        </div>
    </aside>

    <main class="main-content">
        
        <header style="border-bottom: 2px solid #f1c40f; padding-bottom: 20px; margin-bottom: 30px;">
            <h1 style="margin: 0; font-size: 1.8rem; text-transform: uppercase; letter-spacing: 2px;">
                📋 System <span style="color: #f1c40f;">Raportowania</span>
            </h1>
            <p style="color: #666; margin: 5px 0 0 0;">Złóż raport ze swojej ostatniej służby, aby otrzymać wypłatę.</p>
        </header>
        
        <?php if($success_msg): ?>
            <div style="background: rgba(46, 204, 113, 0.1); color: #2ecc71; padding: 15px; border-radius: 4px; margin-bottom: 25px; border: 1px solid #2ecc71;">
                ✅ <?php echo $success_msg; ?>
            </div>
        <?php endif; ?>

        <div class="reports-grid">
            <section>
                <div class="report-form-card">
                    <h3 style="margin: 0 0 20px 0; font-size: 1rem; color: #f1c40f; text-transform: uppercase;">Nowy Raport</h3>
                    <form method="POST">
                        <div class="form-group">
                            <label>Typ Działania</label>
                            <select name="report_type" class="form-control">
                                <option value="Patrol">Patrol Incydentu</option>
                                <option value="Konwój">Raport Konwoju</option>
                                <option value="Informacyjny">Raport Informacyjny</option>
                                <option value="Inne">Inne / Biurowe</option>
                            </select>
                        </div>
                        
                        <div class="time-inputs">
                            <div class="form-group">
                                <label>Od godziny</label>
                                <input type="time" name="time_from" class="form-control" required>
                            </div>
                            <div class="form-group">
                                <label>Do godziny</label>
                                <input type="time" name="time_to" class="form-control" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Szczegółowy opis działań</label>
                            <textarea name="description" class="form-control" style="height: 180px; resize: none;" placeholder="Opisz przebieg służby..." required></textarea>
                        </div>
                        <button type="submit" name="send_report" class="btn-submit">Wyślij do weryfikacji</button>
                    </form>
                </div>
            </section>

            <section>
                <h3 style="margin: 0 0 20px 0; font-size: 1rem; text-transform: uppercase; color: #888;">Twoja Historia (Ostatnie 10)</h3>
                <div class="scroll-area">
                    <?php if ($my_reports->num_rows > 0): ?>
                        <?php while($rep = $my_reports->fetch_assoc()): ?>
                            <div class="report-item">
                                <div class="report-header">
                                    <span>📅 <?php echo date('d.m.Y H:i', strtotime($rep['created_at'])); ?></span>
                                    <span class="report-type"><?php echo htmlspecialchars($rep['report_type']); ?></span>
                                </div>
                                <div style="font-size: 0.9rem; line-height: 1.6; color: #ddd;">
                                    <?php echo nl2br(htmlspecialchars($rep['description'])); ?>
                                </div>
                                <div style="margin-top: 15px; font-size: 0.75rem; color: #f1c40f; font-weight: bold; border-top: 1px solid #222; padding-top: 10px; text-transform: uppercase;">
                                    ⏱️ Czas pracy: <?php echo $rep['hours']; ?> minut
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p style="color: #444; font-style: italic;">Brak wysłanych raportów w bazie.</p>
                    <?php endif; ?>
                </div>
            </section>
        </div>
    </main>
</div>

</body>
</html>