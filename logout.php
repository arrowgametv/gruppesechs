<?php
session_start();
session_unset();
session_destroy();

// KLUCZOWE: Przekierowanie po zniszczeniu sesji
header("Location: index.php");
exit;
?>

/* Stylizacja przycisku w dolnym rogu sidebaru */
.logout-bottom {
    display: flex;
    align-items: center;
    justify-content: center;
    
    /* Fajny, nowoczesny gradient */
    background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
    color: #fff;
    
    text-decoration: none;
    font-weight: bold;
    padding: 12px;
    border-radius: 8px;
    font-size: 0.85rem;
    text-transform: uppercase;
    letter-spacing: 1px;
    
    /* Cień i przejście */
    border: none;
    box-shadow: 0 4px 15px rgba(192, 57, 43, 0.3);
    transition: all 0.3s ease;
    cursor: pointer;
}

.logout-bottom:hover {
    /* Zmiana gradientu na jaśniejszy przy najechaniu */
    background: linear-gradient(135deg, #ff5e62 0%, #ff9966 100%);
    
    /* Mocniejszy blask (glow) */
    box-shadow: 0 0 20px rgba(255, 94, 98, 0.5);
    
    /* Delikatne uniesienie */
    transform: translateY(-2px);
    color: #000; /* Zmiana tekstu na czarny dla kontrastu z jasnym gradientem */
}