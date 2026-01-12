<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit; }
$user_id = $_SESSION['user_id'];

// 1. POBIERANIE DANYCH UŻYTKOWNIKA I ROLI
$stmt = $conn->prepare("SELECT u.*, r.role_name FROM users u JOIN roles r ON u.role_id = r.id WHERE u.id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// 2. WERYFIKACJA RANGI
$management_roles = ['prezes', 'vice prezes', 'dyrektor'];
$user_role_lower = mb_strtolower($user['role_name'], 'UTF-8');

if (!in_array($user_role_lower, $management_roles)) {
    header("Location: dashboard.php?error=no_access");
    exit;
}

// 3. OBSŁUGA DODAWANIA NOWEGO PRZEDMIOTU
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_item'])) {
    $name = trim($_POST['item_name']);
    $cat = trim($_POST['item_category']);
    $qty = intval($_POST['item_quantity']);

    if (!empty($name) && !empty($cat)) {
        $stmt_add = $conn->prepare("INSERT INTO warehouse (item_name, item_category, quantity) VALUES (?, ?, ?)");
        $stmt_add->bind_param("ssi", $name, $cat, $qty);
        $stmt_add->execute();
        header("Location: warehouse.php?msg=added");
        exit;
    }
}

// 4. OBSŁUGA AKTUALIZACJI STANU
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_qty'])) {
    $item_id = intval($_POST['item_id']);
    $new_qty = intval($_POST['new_quantity']);
    
    $stmt_upd = $conn->prepare("UPDATE warehouse SET quantity = ? WHERE id = ?");
    $stmt_upd->bind_param("ii", $new_qty, $item_id);
    $stmt_upd->execute();
    header("Location: warehouse.php?msg=updated");
    exit;
}

// NOWE: OBSŁUGA USUWANIA PRZEDMIOTU
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_item'])) {
    $item_id = intval($_POST['item_id']);
    $stmt_del = $conn->prepare("DELETE FROM warehouse WHERE id = ?");
    $stmt_del->bind_param("i", $item_id);
    $stmt_del->execute();
    header("Location: warehouse.php?msg=deleted");
    exit;
}

// 5. POBIERANIE PRZEDMIOTÓW
$inventory = $conn->query("SELECT * FROM warehouse ORDER BY item_category ASC, item_name ASC");
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title>Magazyn Zarządu – Gruppe Sechs</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        * { font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif !important; }
        body { background: #1a1a1a; color: white; margin: 0; padding: 0; }
        .app-container { display: flex; min-height: 100vh; }
        
        .sidebar {
            width: 250px; position: fixed; height: 100vh; background: #111;
            border-right: 1px solid #333; display: flex; flex-direction: column;
        }

        .sidebar-header { text-align: center; padding: 30px 10px; }
        .sidebar-header img { width: 60px; height: 60px; object-fit: contain; display: block; margin: 0 auto 10px; }
        .sidebar-header span { color: #f1c40f; font-weight: bold; text-transform: uppercase; font-size: 1.1rem; }

        .nav-item { display: block; padding: 15px 25px; color: #ccc; text-decoration: none; font-size: 0.9rem; transition: 0.3s; border-left: 4px solid transparent; }
        .nav-item:hover { background: rgba(241, 196, 15, 0.05); color: #fff; }
        .nav-item.active { color: #f1c40f; background: rgba(241, 196, 15, 0.1); border-left: 4px solid #f1c40f; font-weight: bold; }

        .main-content { flex-grow: 1; margin-left: 250px; padding: 40px; }

        /* Formularz dodawania */
        .add-item-card { background: #111; border: 1px solid #333; padding: 20px; border-radius: 8px; margin-bottom: 30px; display: flex; gap: 15px; align-items: flex-end; }
        .add-group { display: flex; flex-direction: column; flex: 1; }
        .add-group label { color: #f1c40f; font-size: 0.7rem; text-transform: uppercase; margin-bottom: 5px; font-weight: bold; }
        .add-control { background: #0d0d0d; border: 1px solid #333; color: white; padding: 10px; border-radius: 4px; outline: none; }
        .add-control:focus { border-color: #f1c40f; }

        .inventory-table { width: 100%; border-collapse: collapse; background: #111; border-radius: 8px; overflow: hidden; border: 1px solid #333; }
        .inventory-table th { background: #000; color: #f1c40f; padding: 15px; text-align: left; font-size: 0.75rem; text-transform: uppercase; border-bottom: 2px solid #f1c40f; }
        .inventory-table td { padding: 15px; border-bottom: 1px solid #222; font-size: 0.85rem; color: #eee; }

        .qty-input { background: #0d0d0d; border: 1px solid #333; color: #f1c40f; padding: 8px; width: 60px; border-radius: 4px; font-weight: bold; text-align: center; }
        .btn-update { background: #f1c40f; color: #000; border: none; padding: 8px 15px; border-radius: 4px; cursor: pointer; font-weight: bold; font-size: 0.7rem; text-transform: uppercase; }
        .btn-add { background: #2ecc71; color: #000; border: none; padding: 11px 20px; border-radius: 4px; cursor: pointer; font-weight: bold; font-size: 0.75rem; text-transform: uppercase; }
        
        /* NOWE: Przycisk usuwania */
        .btn-delete { background: #e74c3c; color: #fff; border: none; padding: 8px 12px; border-radius: 4px; cursor: pointer; font-weight: bold; font-size: 0.7rem; text-transform: uppercase; margin-left: 5px; }
        .btn-delete:hover { background: #c0392b; }

        /* ZMIANA: Bardziej widoczna kategoria */
        .category-tag { background: #333; color: #f1c40f; padding: 4px 10px; border-radius: 4px; font-size: 0.7rem; font-weight: bold; text-transform: uppercase; border: 1px solid #444; }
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
            
            <a href="admin.php" class="nav-item" style="color: #f1c40f; border-top: 1px solid #333; margin-top: 10px;">🛡️ Zarządzanie G6</a>
            <a href="admin_reports.php" class="nav-item" style="color: #f1c40f;">🛡️ Zarządzanie Raportami</a>
            <a href="warehouse.php" class="nav-item active" style="color: #f1c40f;">📦 Magazyn</a>
        </nav>
    </aside>

    <main class="main-content">
        <header style="border-bottom: 2px solid #f1c40f; padding-bottom: 20px; margin-bottom: 30px;">
            <h1 style="margin: 0; font-size: 1.8rem; text-transform: uppercase; letter-spacing: 2px;">
                🛡️ Zarządzanie <span style="color: #f1c40f;">Magazynem</span>
            </h1>
            <p style="color: #666; margin: 5px 0 0 0;">Panel kontrolny wyposażenia Gruppe Sechs.</p>
        </header>

        <h3 style="color: #f1c40f; font-size: 0.9rem; text-transform: uppercase; margin-bottom: 15px;">➕ Dodaj nowy przedmiot</h3>
        <form method="POST" class="add-item-card">
            <div class="add-group">
                <label>Nazwa przedmiotu</label>
                <input type="text" name="item_name" class="add-control" placeholder="np. Glock 17" required>
            </div>
            <div class="add-group">
                <label>Kategoria</label>
                <select name="item_category" class="add-control" required>
                    <option value="Broń">Broń</option>
                    <option value="Ochrona">Ochrona</option>
                    <option value="Sprzęt">Sprzęt</option>
                    <option value="Amunicja">Amunicja</option>
                    <option value="Inne">Inne</option>
                </select>
            </div>
            <div class="add-group" style="flex: 0.3;">
                <label>Ilość</label>
                <input type="number" name="item_quantity" class="add-control" value="0" min="0" required>
            </div>
            <button type="submit" name="add_item" class="btn-add">Dodaj przedmiot</button>
        </form>

        <table class="inventory-table">
            <thead>
                <tr>
                    <th>Kategoria</th>
                    <th>Nazwa przedmiotu</th>
                    <th>Aktualna Ilość</th>
                    <th>Akcja</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($inventory->num_rows > 0): ?>
                    <?php while($item = $inventory->fetch_assoc()): ?>
                    <tr>
                        <td><span class="category-tag"><?php echo htmlspecialchars($item['item_category']); ?></span></td>
                        <td style="font-weight: bold;"><?php echo htmlspecialchars($item['item_name']); ?></td>
                        <td>
                            <form method="POST" style="display: inline-flex; align-items: center; gap: 5px;">
                                <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
                                <input type="number" name="new_quantity" class="qty-input" value="<?php echo $item['quantity']; ?>">
                                <button type="submit" name="update_qty" class="btn-update">Zaktualizuj</button>
                            </form>
                        </td>
                        <td>
                            <form method="POST" style="display: inline;" onsubmit="return confirm('Czy na pewno chcesz usunąć ten przedmiot z magazynu?');">
                                <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
                                <button type="submit" name="delete_item" class="btn-delete">Usuń</button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="4" style="text-align: center; color: #444;">Magazyn jest pusty.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </main>
</div>

</body>
</html>