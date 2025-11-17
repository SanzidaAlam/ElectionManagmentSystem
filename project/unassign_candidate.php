<?php
session_start();
include "config.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $candidate_id = isset($_POST['candidate_id']) ? intval($_POST['candidate_id']) : 0;
    $election_id  = isset($_POST['election_id']) ? intval($_POST['election_id']) : 0;

    if ($candidate_id > 0 && $election_id > 0) {
        $stmt = $conn->prepare("UPDATE candidates SET election_id = NULL WHERE candidate_id = ? AND election_id = ?");
        $stmt->bind_param("ii", $candidate_id, $election_id);
        $stmt->execute();
        $stmt->close();
        $_SESSION['flash_msg'] = "Candidate unassigned successfully.";
    } else {
        $_SESSION['flash_msg'] = "Invalid request.";
    }
}

header("Location: assign_candidate.php");
exit;
?>
