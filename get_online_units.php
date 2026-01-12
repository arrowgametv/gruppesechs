<?php
include 'config.php';

// Pobieramy jednostki - PWC (is_pwc = 1) zawsze na samej górze
$sql_online = "SELECT id, first_name, last_name, badge_number, status, is_pwc 
               FROM users 
               WHERE status IN ('on_duty', 'break') 
               ORDER BY is_pwc DESC, badge_number ASC";
$result_online = $conn->query($sql_online);

$html = "";

if ($result_online->num_rows > 0) {
    while($row = $result_online->fetch_assoc()) {
        $status_text = ($row['status'] == 'on_duty') ? 'W SŁUŻBIE' : 'PRZERWA';
        
        // Ikonka tarczy dla PWC
        $pwc_badge = ($row['is_pwc'] == 1) ? '<span style="color: #f1c40f; margin-left: 8px;" title="Watch Commander">🛡️ PWC</span>' : '';
        
        // Specjalna klasa dla wiersza PWC (lekko złote tło)
        $pwc_style = ($row['is_pwc'] == 1) ? 'style="border-left: 4px solid #f1c40f; background: rgba(241,196,15,0.1);"' : '';

        $html .= '<div class="staff-item" '.$pwc_style.'>
                    <div class="staff-info">
                        <span class="status-dot status-'.$row['status'].'"></span>
                        <span class="staff-badge">'.htmlspecialchars($row['badge_number']).'</span>
                        <span class="staff-name">'.htmlspecialchars($row['first_name'] . ' ' . $row['last_name']).$pwc_badge.'</span>
                    </div>
                    <div class="staff-tag">'.$status_text.'</div>
                  </div>';
    }
} else {
    $html = '<p class="empty-msg">Brak jednostek na służbie</p>';
}

echo json_encode([
    'count' => $result_online->num_rows,
    'html' => $html
]);