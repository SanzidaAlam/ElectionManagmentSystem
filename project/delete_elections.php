<?php
session_start();
include "config.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

if (isset($_POST['election_id'])) {
    $id = $_POST['election_id'];

    // Delete all related votes first (to prevent foreign key constraint errors)
    $stmt_votes = $conn->prepare("DELETE FROM votes WHERE election_id = ?");
    $stmt_votes->bind_param("i", $id);
    $stmt_votes->execute();
    $stmt_votes->close();

    // Now delete the election itself
    $stmt_election = $conn->prepare("DELETE FROM elections WHERE election_id = ?");
    $stmt_election->bind_param("i", $id);
    $stmt_election->execute();
    $stmt_election->close();

    $_SESSION['flash_msg'] = "Election deleted successfully.";
}

header("Location: create_election.php");
exit;
?>
