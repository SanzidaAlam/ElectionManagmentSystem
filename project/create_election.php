<?php
session_start();
include "config.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'];
    $description = $_POST['description'];
    $start_time = $_POST['start_time'];
    $end_time = $_POST['end_time'];
    $now = date('Y-m-d H:i:s');

    if ($now < $start_time) {
        $status = 'upcoming';
    } elseif ($now >= $start_time && $now <= $end_time) {
        $status = 'ongoing';
    } else {
        $status = 'completed';
    }

    $stmt = $conn->prepare("INSERT INTO elections (title, description, start_time, end_time, status) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sssss", $title, $description, $start_time, $end_time, $status);

    if ($stmt->execute()) {
        $message = "<p class='success'>Election created successfully!</p>";
    } else {
        $message = "<p class='error'>Error creating election: " . $conn->error . "</p>";
    }
    $stmt->close();
}

$result = $conn->query("SELECT * FROM elections ORDER BY start_time DESC");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Create Election</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            margin: 0;
            padding: 20px;
        }
        .container {
            width: 80%;
            margin: auto;
            background: #fff;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        h2 {
            color: #333;
        }
        form {
            margin-bottom: 25px;
        }
        label {
            display: block;
            margin: 8px 0 4px;
            font-weight: bold;
        }
        input, textarea {
            width: 100%;
            padding: 10px;
            margin-bottom: 15px;
            border: 1px solid #ccc;
            border-radius: 5px;
        }
        button {
            background: #28a745;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
        }
        button:hover {
            background: #218838;
        }
        .success {
            color: green;
            font-weight: bold;
        }
        .error {
            color: red;
            font-weight: bold;
        }
        /* Accordion Styles */
        .accordion-item {
            background: #f9f9f9;
            border: 1px solid #ddd;
            border-radius: 8px;
            margin-bottom: 10px;
            overflow: hidden;
        }
        .accordion-header {
            background: #007bff;
            color: white;
            padding: 15px;
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-weight: bold;
            transition: background 0.3s;
        }
        .accordion-header:hover {
            background: #0056b3;
        }
        .accordion-content {
            display: none;
            background: #fff;
            padding: 15px;
            border-top: 1px solid #ddd;
        }
        .accordion-content p {
            margin: 8px 0;
        }
        .delete-btn {
            background: #dc3545;
            color: white;
            padding: 8px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }
        .delete-btn:hover {
            background: #c82333;
        }
        .status {
            padding: 5px 10px;
            border-radius: 5px;
            font-size: 13px;
        }
        .upcoming { background: #ffc107; color: #000; }
        .ongoing { background: #28a745; color: #fff; }
        .completed { background: #6c757d; color: #fff; }
    </style>
</head>
<body>
    <div class="container">
        <h2>Create Election</h2>
        <?php echo $message; ?>

        <form method="POST">
            <label for="title">Election Title:</label>
            <input type="text" name="title" required>

            <label for="description">Description:</label>
            <textarea name="description" required></textarea>

            <label for="start_time">Start date:</label>
            <input type="date" name="start_time" required>

            <label for="end_time">End date:</label>
            <input type="date" name="end_time" required>

            <button type="submit">Create Election</button>
        </form>

        <h2>All Elections</h2>

        <?php while ($row = $result->fetch_assoc()) { ?>
        <div class="accordion-item">
            <div class="accordion-header">
                <span><?php echo htmlspecialchars($row['title']); ?></span>
                <span class="status <?php echo $row['status']; ?>"><?php echo ucfirst($row['status']); ?></span>
            </div>
            <div class="accordion-content">
                <p><strong>ID:</strong> <?php echo $row['election_id']; ?></p>
                <p><strong>Description:</strong> <?php echo htmlspecialchars($row['description']); ?></p>
                <p><strong>Start Date:</strong> <?php echo $row['start_time']; ?></p>
                <p><strong>End Date:</strong> <?php echo $row['end_time']; ?></p>

                <form method="POST" action="delete_elections.php">
                    <input type="hidden" name="election_id" value="<?php echo $row['election_id']; ?>">
                    <button type="submit" class="delete-btn">Delete</button>
                </form>
            </div>
        </div>
        <?php } ?>
    </div>

    <script>
        const accordions = document.querySelectorAll('.accordion-header');
        accordions.forEach(header => {
            header.addEventListener('click', () => {
                const content = header.nextElementSibling;
                const isOpen = content.style.display === 'block';
                
                // Close all others
                document.querySelectorAll('.accordion-content').forEach(c => c.style.display = 'none');
                
                // Toggle current
                content.style.display = isOpen ? 'none' : 'block';
            });
        });
    </script>
</body>
</html>

