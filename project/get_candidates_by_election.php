<?php
include "config.php";

if (isset($_GET['election_id'])) {
    $election_id = intval($_GET['election_id']);
    $stmt = $conn->prepare("
        SELECT c.candidate_id, u.name, u.email 
        FROM candidates c 
        JOIN users u ON c.user_id = u.user_id 
        WHERE c.election_id = ?
    ");
    $stmt->bind_param("i", $election_id);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows > 0) {
        echo '<option value="">-- choose candidate --</option>';
        while ($r = $res->fetch_assoc()) {
            echo '<option value="'.$r['candidate_id'].'">'.htmlspecialchars($r['name'].' ('.$r['email'].')').'</option>';
        }
    } else {
        echo '<option value="">No candidates found</option>';
    }
}
?>
