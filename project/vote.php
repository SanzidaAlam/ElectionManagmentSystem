<?php
session_start();
include "config.php";

// ✅ Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// ✅ Get voter record
$stmt = $conn->prepare("SELECT voter_id, is_verified FROM voters WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$voter_result = $stmt->get_result();
$voter = $voter_result->fetch_assoc();

if (!$voter || $voter['is_verified'] != 1) {
    die("❌ You are not a verified voter.");
}

$voter_id = $voter['voter_id'];

// ✅ Handle vote submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $candidate_id = intval($_POST['candidate_id']);
    $election_id = intval($_POST['election_id']);

    // Check if already voted in this election
    $vote_check = $conn->prepare("SELECT * FROM votes WHERE voter_id=? AND election_id=?");
    $vote_check->bind_param("ii", $voter_id, $election_id);
    $vote_check->execute();
    $already_voted = $vote_check->get_result()->num_rows > 0;

    if (!$already_voted) {
        $stmt = $conn->prepare("INSERT INTO votes (voter_id, candidate_id, election_id) VALUES (?, ?, ?)");
        $stmt->bind_param("iii", $voter_id, $candidate_id, $election_id);

        if ($stmt->execute()) {
            $_SESSION['success'] = "✅ Your vote for this election has been recorded!";
            header("Location: vote.php");
            exit;
        } else {
            $error = "❌ Error submitting vote.";
        }
    } else {
        $error = "⚠ You have already voted in this election.";
    }
}

// ✅ Fetch all ongoing elections
$election_sql = "SELECT * FROM elections WHERE status='ongoing';";
$elections_result = $conn->query($election_sql);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Vote - Election System</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            padding: 20px;
        }
        .container {
            max-width: 800px;
            margin: auto;
            background: #fff;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 6px 18px rgba(0,0,0,0.1);
        }
        h2 { text-align: center; color: #333; }
        h3 { color: #007bff; margin-bottom: 8px; }
        .success { color: green; font-weight: bold; text-align: center; }
        .error { color: red; font-weight: bold; text-align: center; }
        .accordion {
            border: 2px solid #007bff;
            border-radius: 10px;
            margin: 15px 0;
            overflow: hidden;
        }
        .accordion-header {
            background: #007bff;
            color: white;
            padding: 15px;
            cursor: pointer;
            font-weight: bold;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .accordion-header:hover {
            background: #0056b3;
        }
        .accordion-content {
            display: none;
            padding: 20px;
            border-top: 1px solid #007bff;
            background: #f9f9f9;
        }
        .candidate {
            border: 1px solid #ddd;
            margin: 12px 0;
            padding: 15px;
            border-radius: 8px;
            background: white;
        }
        button {
            background: #007bff;
            color: white;
            padding: 10px 16px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: bold;
        }
        button:hover {
            background: #0056b3;
        }
        .logout {
            display: block;
            margin-top: 25px;
            text-align: center;
            background: #dc3545;
            padding: 10px;
            border-radius: 6px;
            color: white;
            text-decoration: none;
        }
        .arrow {
            font-size: 20px;
            transition: transform 0.3s;
        }
        .rotate {
            transform: rotate(90deg);
        }
    </style>
</head>
<body>
<div class="container">
    <h2>Ongoing Elections</h2>

    <?php if (isset($_SESSION['success'])): ?>
        <p class="success"><?= $_SESSION['success']; unset($_SESSION['success']); ?></p>
    <?php endif; ?>
    <?php if (isset($error)) echo "<p class='error'>$error</p>"; ?>

    <?php if ($elections_result->num_rows === 0): ?>
        <p class="error">❌ No ongoing elections right now.</p>
    <?php else: ?>
        <?php while ($election = $elections_result->fetch_assoc()): ?>
            <?php
            $election_id = $election['election_id'];

            // Check if voter already voted in this election
            $vote_check = $conn->prepare("SELECT * FROM votes WHERE voter_id=? AND election_id=?");
            $vote_check->bind_param("ii", $voter_id, $election_id);
            $vote_check->execute();
            $already_voted = $vote_check->get_result()->num_rows > 0;

            // Fetch candidates
            $candidate_sql = "
                SELECT c.candidate_id, u.name, c.party, c.manifesto 
                FROM candidates c
                JOIN users u ON c.user_id = u.user_id
                WHERE c.status='approved' AND c.election_id = ?";
            $stmt = $conn->prepare($candidate_sql);
            $stmt->bind_param("i", $election_id);
            $stmt->execute();
            $candidates = $stmt->get_result();
            ?>
            
            <div class="accordion">
                <div class="accordion-header" onclick="toggleAccordion(this)">
                    <span><?= htmlspecialchars($election['title']); ?></span>
                    <span class="arrow">▶</span>
                </div>
                <div class="accordion-content">
                    <p><strong>Description:</strong> <?= htmlspecialchars($election['description'] ?? 'No description available'); ?></p>

                    <?php if ($already_voted): ?>
                        <p class="success">✅ You have already voted in this election.</p>
                    <?php else: ?>
                        <form method="POST">
                            <input type="hidden" name="election_id" value="<?= $election_id; ?>">
                            <?php while ($row = $candidates->fetch_assoc()): ?>
                                <div class="candidate">
                                    <h4><?= htmlspecialchars($row['name']); ?> (<?= htmlspecialchars($row['party']); ?>)</h4>
                                    <p><strong>Manifesto:</strong> <?= htmlspecialchars($row['manifesto']); ?></p>
                                    <button type="submit" name="candidate_id" value="<?= $row['candidate_id']; ?>">Vote</button>
                                </div>
                            <?php endwhile; ?>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        <?php endwhile; ?>
    <?php endif; ?>

    <a href="dashboard_voter.php" class="logout">⬅ Back to Dashboard</a>
</div>

<script>
function toggleAccordion(header) {
    const content = header.nextElementSibling;
    const arrow = header.querySelector('.arrow');
    content.style.display = content.style.display === 'block' ? 'none' : 'block';
    arrow.classList.toggle('rotate');
}
</script>
</body>
</html>
