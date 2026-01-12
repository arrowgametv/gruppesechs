<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit; }

$target_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$admin_id = $_SESSION['user_id'];

// Pobieranie danych pracownika
$sql = "SELECT u.*, r.role_name FROM users u JOIN roles r ON u.role_id = r.id WHERE u.id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $target_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user) { die("Nie znaleziono pracownika."); }

// Logika notatek
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_note'])) {
    $content = trim($_POST['note_content']);
    if (!empty($content)) {
        $stmt_note = $conn->prepare("INSERT INTO employee_notes (user_id, admin_id, content) VALUES (?, ?, ?)");
        $stmt_note->bind_param("iis", $target_id, $admin_id, $content);
        $stmt_note->execute();
        header("Location: employee_details.php?id=" . $target_id);
        exit;
    }
}

$notes_res = $conn->query("SELECT n.*, a.first_name as af, a.last_name as al FROM employee_notes n JOIN users a ON n.admin_id = a.id WHERE n.user_id = $target_id ORDER BY n.created_at DESC");
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title>Kartoteka: <?php echo htmlspecialchars($user['first_name']); ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        /* TŁO CAŁEJ STRONY - DOPASOWANE DO RESZTY PANELU */
        body { 
            background-color: #1a1a1a !important; /* Kolor reszty panelu */
            color: #eee;
            margin: 0;
            padding: 0;
        }

        .wrapper { width: 100%; max-width: 1400px; margin: 0 auto; padding: 20px; display: block !important; }
        
        /* PASEK NA SAMEJ GÓRZE */
        .top-header { 
            width: 100%; 
            display: block; 
            margin-bottom: 30px; 
            padding-bottom: 20px; 
            border-bottom: 1px solid #333; 
        }

        .btn-back { 
            display: inline-block !important; 
            background: #2a2a2a; 
            color: #f1c40f; 
            text-decoration: none; 
            padding: 12px 25px; 
            border-radius: 4px; 
            border: 1px solid #f1c40f; 
            font-weight: bold; 
            text-transform: uppercase;
            font-size: 0.75rem;
            transition: 0.3s; 
        }
        .btn-back:hover { background: #f1c40f; color: #000; }

        /* UKŁAD DWUKOLUMNOWY */
        .details-grid { 
            display: grid; 
            grid-template-columns: 350px 1fr; 
            gap: 30px; 
            align-items: start;
        }

        /* LEWA KARTA - CIEMNIEJSZA OD TŁA DLA KONTRASTU */
        .info-card { background: #111; border: 1px solid #f1c40f; padding: 25px; border-radius: 4px; box-shadow: 0 4px 10px rgba(0,0,0,0.3); }
        .avatar-main { width: 100%; height: auto; min-height: 250px; object-fit: cover; border-radius: 4px; border: 1px solid #333; margin-bottom: 20px; background: #000; }

        /* WYPOSAŻENIE (ŚPB) - ŁADNA RAMKA */
        .eq-status { 
            background: #111; padding: 20px; border-radius: 8px; border: 1px solid #333;
            border-top: 4px solid #f1c40f; margin-bottom: 30px; box-shadow: 0 4px 15px rgba(0,0,0,0.3);
        }
        .eq-grid { display: grid; grid-template-columns: repeat(5, 1fr); gap: 12px; margin-top: 15px; }
        .eq-box { 
            background: #0d0d0d; padding: 12px; border: 1px solid #222; 
            text-align: center; border-radius: 6px; transition: 0.3s;
        }
        .eq-box:hover { border-color: #f1c40f; transform: translateY(-2px); }
        .eq-box small { display: block; color: #f1c40f; font-size: 0.6rem; text-transform: uppercase; margin-bottom: 5px; opacity: 0.8; }
        .eq-box b { color: #fff; font-size: 0.8rem; font-family: 'Courier New', monospace; }
        .eq-empty { color: #444 !important; font-style: italic; }

        /* DOKUMENTY */
        .doc-section { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; margin-top: 20px; }
        .doc-card { background: #111; border: 1px solid #333; padding: 15px; border-radius: 4px; text-align: center; box-shadow: 0 2px 8px rgba(0,0,0,0.2); }
        .doc-card img { width: 100%; height: 180px; object-fit: contain; background: #050505; border-radius: 4px; margin-bottom: 10px; border: 1px solid #222; }

        /* NOTATKI */
        .note-item { background: #111; border-left: 4px solid #f1c40f; padding: 20px; margin-bottom: 15px; border-radius: 0 4px 4px 0; }
        
        textarea { width: 100%; height: 80px; background: #0d0d0d; border: 1px solid #333; color: #fff; padding: 15px; border-radius: 4px; margin-bottom: 10px; resize: none; }
        textarea:focus { border-color: #f1c40f; outline: none; }
    </style>
</head>
<body>

<div class="wrapper">
    
    <header class="top-header">
        <a href="admin.php" class="btn-back">⬅ POWRÓT DO ZARZĄDZANIA</a>
    </header>

    <div class="details-grid">
        
        <aside class="info-card">
            <?php 
                $avatar_path = !empty($user['avatar']) ? htmlspecialchars($user['avatar']) : 'assets/images/default_avatar.png';
            ?>
            <img src="<?php echo $avatar_path; ?>" class="avatar-main" onerror="this.src='https://i.imgur.com/8K9Xz9I.png';">
            
            <h2 style="color:#f1c40f; text-align:center; margin-bottom: 20px;"><?php echo htmlspecialchars($user['first_name'].' '.$user['last_name']); ?></h2>
            
            <div style="background: #0d0d0d; padding: 15px; border-radius: 4px; margin-bottom: 10px; border: 1px solid #222;">
                <small style="color: #666; text-transform: uppercase; font-size: 0.6rem;">Ranga</small>
                <div style="color: #fff; font-weight: bold; font-size: 1rem;"><?php echo strtoupper($user['role_name']); ?></div>
            </div>

            <div style="background: #0d0d0d; padding: 15px; border-radius: 4px; border: 1px solid #222;">
                <small style="color: #666; text-transform: uppercase; font-size: 0.6rem;">Odznaka</small>
                <div style="color: #f1c40f; font-weight: bold; font-size: 1rem;">#<?php echo htmlspecialchars($user['badge_number']); ?></div>
            </div>
        </aside>

        <main>
            
            <div class="eq-status">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <h3 style="margin:0; font-size: 0.85rem; color: #eee; text-transform: uppercase;">🛡️ Ewidencja Wyposażenia ŚPB</h3>
                    <span style="font-size: 0.6rem; color: #555;">OSTATNIA AKTUALIZACJA: <?php echo date('d.m.Y'); ?></span>
                </div>
                
                <div class="eq-grid">
                    <?php 
                    $equipment = [
                        'Pałka' => $user['equipment_palka'],
                        'Kajdanki' => $user['equipment_kajdanki'],
                        'Broń' => $user['equipment_weapon'],
                        'Taser' => $user['equipment_tazer'],
                        'Kartridże' => $user['equipment_kadridz']
                    ];
                    foreach($equipment as $label => $val): 
                        $isEmpty = empty($val) || $val == '---';
                    ?>
                        <div class="eq-box">
                            <small><?php echo $label; ?></small>
                            <b class="<?php echo $isEmpty ? 'eq-empty' : ''; ?>">
                                <?php echo $isEmpty ? 'BRAK' : htmlspecialchars($val); ?>
                            </b>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <h3 style="border-bottom: 1px solid #333; padding-bottom: 10px; color:#f1c40f; font-size: 1rem;">📁 DOKUMENTACJA FOTOGRAFICZNA</h3>
            <div class="doc-section">
                <?php 
                $docs = [['Dowód', $user['doc_id_card']], ['Prawo Jazdy', $user['doc_driver_license']], ['Broń', $user['doc_weapon_permit']], ['Niekaralność', $user['doc_criminal_record']]];
                foreach($docs as $doc): ?>
                    <div class="doc-card">
                        <small style="color:#888; display:block; margin-bottom:10px;"><?php echo $doc[0]; ?></small>
                        <?php if(!empty($doc[1])): ?>
                            <img src="<?php echo htmlspecialchars($doc[1]); ?>" onerror="this.src='https://i.imgur.com/vR0V4uO.png';">
                            <a href="<?php echo htmlspecialchars($doc[1]); ?>" target="_blank" style="color:#3498db; font-size:0.7rem; text-decoration:none;">OTWÓRZ PEŁNY SKAN</a>
                        <?php else: ?>
                            <div style="height:180px; display:flex; align-items:center; justify-content:center; color:#444; font-size:0.7rem; border: 1px dashed #333; background: #0d0d0d;">BRAK DANYCH</div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>

            <div style="margin-top:40px;">
                <h3 style="border-bottom: 1px solid #333; padding-bottom: 10px; color:#f1c40f; font-size: 1rem;">📝 KARTOTEKA SŁUŻBOWA</h3>
                <form method="POST" style="margin-top:20px;">
                    <textarea name="note_content" placeholder="Wpisz nową notatkę..." required></textarea>
                    <button type="submit" name="add_note" style="background:#f1c40f; color:#000; border:none; padding:12px 25px; font-weight:bold; cursor:pointer; border-radius:4px;">ZAPISZ WPIS W AKTACH</button>
                </form>

                <div style="margin-top:25px;">
                    <?php while($n = $notes_res->fetch_assoc()): ?>
                        <div class="note-item">
                            <small style="color:#666;"><?php echo $n['created_at']; ?> | Sporządził: <?php echo htmlspecialchars($n['af'].' '.$n['al']); ?></small>
                            <p style="margin-top:10px; font-size:0.9rem; color: #ddd;"><?php echo nl2br(htmlspecialchars($n['content'])); ?></p>
                        </div>
                    <?php endwhile; ?>
                </div>
            </div>

        </main>
    </div>
</div>

</body>
</html>