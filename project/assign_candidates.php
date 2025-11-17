<?php
session_start();
include "config.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$message = "";

// ✅ Assign Candidate
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign'])) {
    $candidate_id = isset($_POST['candidate_id']) ? intval($_POST['candidate_id']) : 0;
    $election_id  = isset($_POST['election_id']) ? intval($_POST['election_id']) : 0;

    if ($candidate_id > 0 && $election_id > 0) {
        $stmt = $conn->prepare("UPDATE candidates SET election_id = ? WHERE candidate_id = ?");
        $stmt->bind_param("ii", $election_id, $candidate_id);
        if ($stmt->execute()) {
            $message = "<span class='success'>✅ Candidate assigned successfully.</span>";
        } else {
            $message = "<span class='error'>❌ Assignment failed: " . htmlspecialchars($stmt->error) . "</span>";
        }
        $stmt->close();
    } else {
        $message = "<span class='error'>❌ Please select a candidate and an election.</span>";
    }
}

// ✅ Unassign Candidate
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['unassign'])) {
    $election_id  = isset($_POST['unassign_election_id']) ? intval($_POST['unassign_election_id']) : 0;
    $candidate_id = isset($_POST['unassign_candidate_id']) ? intval($_POST['unassign_candidate_id']) : 0;

    if ($election_id > 0 && $candidate_id > 0) {
        $stmt = $conn->prepare("UPDATE candidates SET election_id = NULL WHERE candidate_id = ? AND election_id = ?");
        $stmt->bind_param("ii", $candidate_id, $election_id);
        if ($stmt->execute()) {
            $message = "<span class='success'>✅ Candidate unassigned successfully.</span>";
        } else {
            $message = "<span class='error'>❌ Unassignment failed: " . htmlspecialchars($stmt->error) . "</span>";
        }
        $stmt->close();
    } else {
        $message = "<span class='error'>❌ Please select an election and candidate.</span>";
    }
}

// Fetch candidates
$candidatesSql = "
    SELECT c.candidate_id, u.name, u.email
    FROM candidates c
    JOIN users u ON c.user_id = u.user_id
    WHERE c.status = 'approved' AND c.election_id IS NULL
    ORDER BY u.name
";
$candidates = $conn->query($candidatesSql);

// Fetch elections
$elections = $conn->query("SELECT election_id, title, start_time, end_time FROM elections ORDER BY start_time DESC");

// For unassignment dropdowns — show elections that have candidates
$elections_with_candidates = $conn->query("
    SELECT DISTINCT e.election_id, e.title 
    FROM elections e
    JOIN candidates c ON e.election_id = c.election_id
    WHERE c.election_id IS NOT NULL
    ORDER BY e.start_time DESC
");
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Assign Candidate to Election</title>
    <style>
        body { font-family: Arial, sans-serif; background:#f4f6f9; margin:0; padding:30px; }
        .card { max-width:560px; margin:0 auto 40px; background:#fff; padding:20px; border-radius:8px; box-shadow:0 6px 18px rgba(0,0,0,0.08); }
        h2{margin-top:0}
        label{display:block;margin:8px 0 6px;font-weight:600}
        select, button { width:100%; padding:10px; border-radius:6px; border:1px solid #ccd; margin-bottom:10px; }
        button { background:#007bff; color:#fff; border:none; cursor:pointer; }
        button:hover{background:#0056b3}
        .success{color:green;display:block;margin-bottom:10px;}
        .error{color:red;display:block;margin-bottom:10px;}
        .note{font-size:0.9rem;color:#666;margin-top:8px}
    </style>
    <script>
    function loadCandidatesForElection(eid) {
        const xhr = new XMLHttpRequest();
        xhr.open("GET", "get_candidates_by_election.php?election_id=" + eid, true);
        xhr.onload = function() {
            if (xhr.status === 200) {
                document.getElementById("unassign_candidate_id").innerHTML = xhr.responseText;
            }
        };
        xhr.send();
    }
    </script>
</head>
<body>

  <div class="card">
    <h2>Assign Candidate to Election</h2>
    <?php if ($message) echo $message; ?>

    <form method="post">
        <label for="candidate_id">Select Candidate (approved & unassigned)</label>
        <select name="candidate_id" required>
            <option value="">-- choose candidate --</option>
            <?php
            if ($candidates && $candidates->num_rows > 0) {
                while ($r = $candidates->fetch_assoc()) {
                    $cid = (int)$r['candidate_id'];
                    echo '<option value="'.$cid.'">'.htmlspecialchars($r['name'].' ('.$r['email'].')').'</option>';
                }
            } else {
                echo '<option value="">No approved, unassigned candidates available</option>';
            }
            ?>
        </select>

        <label for="election_id">Select Election</label>
        <select name="election_id" required>
            <option value="">-- choose election --</option>
            <?php
            if ($elections && $elections->num_rows > 0) {
                while ($e = $elections->fetch_assoc()) {
                    $eid = (int)$e['election_id'];
                    $label = $e['title'] . " (" . $e['start_time'] . " → " . $e['end_time'] . ")";
                    echo '<option value="'.$eid.'">'.htmlspecialchars($label).'</option>';
                }
            } else {
                echo '<option value="">No elections found</option>';
            }
            ?>
        </select>

        <button type="submit" name="assign">Assign Candidate</button>
    </form>

    <p class="note">Tip: only approved candidates who are not already assigned to an election are shown here.</p>
  </div>

  <!-- ✅ Unassign Section -->
  <div class="card">
    <h2>Unassign Candidate from Election</h2>
    <form method="post">
        <label for="unassign_election_id">Select Election</label>
        <select name="unassign_election_id" id="unassign_election_id" required onchange="loadCandidatesForElection(this.value)">
            <option value="">-- choose election --</option>
            <?php
            if ($elections_with_candidates && $elections_with_candidates->num_rows > 0) {
                while ($e = $elections_with_candidates->fetch_assoc()) {
                    echo '<option value="'.$e['election_id'].'">'.htmlspecialchars($e['title']).'</option>';
                }
            } else {
                echo '<option value="">No elections with assigned candidates</option>';
            }
            ?>
        </select>

        <label for="unassign_candidate_id">Select Candidate (assigned to this election)</label>
        <select name="unassign_candidate_id" id="unassign_candidate_id" required>
            <option value="">-- select election first --</option>
        </select>

        <button type="submit" name="unassign">Unassign Candidate</button>
    </form>
    <p class="note">Tip: only shows candidates currently assigned to the selected election.</p>
    <p class="note"><a href="dashboard_admin.php">← Back to Admin Dashboard</a></p>
  </div>

</body>
</html>
