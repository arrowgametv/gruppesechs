<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$sql_all = "SELECT u.first_name, u.last_name, u.avatar, u.badge_number, u.phone_number, r.role_name 
            FROM users u 
            JOIN roles r ON u.role_id = r.id 
            ORDER BY r.id DESC";
$employees_res = $conn->query($sql_all);
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="assets/css/style.css">
    <title>Baza Pracowników - Gruppe Sechs</title>
    <style>
        body {
    background: #1a1a1a;
    color: white;
    font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
    margin: 0;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .header-section {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 40px;
            border-bottom: 2px solid #f1c40f;
            padding-bottom: 20px;
        }

        .btn-back {
            background: #222;
            color: #f1c40f;
            text-decoration: none;
            padding: 10px 20px;
            border-radius: 4px;
            border: 1px solid #f1c40f;
            font-size: 0.8rem;
            font-weight: bold;
            transition: 0.3s;
        }

        .btn-back:hover {
            background: #f1c40f;
            color: #000;
        }

        /* STYL RAMKI PRACOWNIKA */
        .employee-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 25px;
        }

        .employee-card {
    background: #111;
    border: 1px solid #333;
    border-left: 4px solid #f1c40f;
    padding: 20px;
    border-radius: 8px;
    font-family: 'Segoe UI', sans-serif; /* Jednolita czcionka */

        }

        .employee-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.4);
            border-color: #f1c40f;
        }

        /* Znak wodny w tle karty */
        .employee-card::after {
            content: "G6";
            position: absolute;
            right: -10px;
            bottom: -10px;
            font-size: 5rem;
            color: rgba(255, 255, 255, 0.03);
            font-weight: 900;
            pointer-events: none;
        }

        .emp-avatar {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #333;
            margin-right: 20px;
            box-shadow: 0 0 10px rgba(0,0,0,0.5);
        }

        .emp-details {
            flex-grow: 1;
        }

.emp-name {
    font-size: 1rem; /* 16px */
    font-weight: 600;
    color: #ffffff;
        }

        .emp-rank {
    font-size: 0.75rem; /* 12px */
    text-transform: uppercase;
    color: #f1c40f;
    letter-spacing: 1px;
        }

        .emp-meta {
            display: flex;
            gap: 15px;
            font-size: 0.7rem;
            color: #888;
        }

        .emp-meta span b {
            color: #ccc;
        }

        .phone-badge {
            display: inline-block;
            margin-top: 10px;
            background: rgba(46, 204, 113, 0.1);
            color: #2ecc71;
            padding: 3px 8px;
            border-radius: 4px;
            font-family: monospace;
            font-size: 0.75rem;
        }
    </style>
</head>
<body>

    <div class="container">
        <header class="header-section">
            <h1 style="margin: 0; font-size: 1.8rem; letter-spacing: -1px;">🗃️ BAZA PERSONELU <span style="color: #f1c40f;">GRUPPE SECHS</span></h1>
            <a href="dashboard.php" class="btn-back">⬅ POWRÓT</a>
        </header>

        <div class="employee-grid">
            <?php while($emp = $employees_res->fetch_assoc()): ?>
                <div class="employee-card">
                    <img src="<?php echo !empty($emp['avatar']) ? htmlspecialchars($emp['avatar']) : 'assets/images/default_avatar.png'; ?>" 
                         class="emp-avatar" 
                         onerror="this.src='https://i.imgur.com/8K9Xz9I.png';">
                    
                    <div class="emp-details">
                        <span class="emp-name"><?php echo htmlspecialchars($emp['first_name'] . ' ' . $emp['last_name']); ?></span>
                        <span class="emp-rank"><?php echo htmlspecialchars($emp['role_name']); ?></span>
                        
                        <div class="emp-meta">
                            <span>ODZNAKA: <b>#<?php echo htmlspecialchars($emp['badge_number']); ?></b></span>
                        </div>

                        <?php if(!empty($emp['phone_number'])): ?>
                            <div class="phone-badge">
                                📞 <?php echo htmlspecialchars($emp['phone_number']); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    </div>

</body>
</html>