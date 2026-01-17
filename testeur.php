<?php
session_start();
if (isset($_SESSION['user_email'])) {
    echo "✅ Session active : " . $_SESSION['user_email'];
} else {
    echo "❌ Pas de session";
}
?>