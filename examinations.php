
<?php
session_start();
require_once "db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION["user_id"];
$message = "";

// Get examination for editing
$edit_exam = null;

if (isset($_GET["edit"])) {
    $id = (int)$_GET["edit"];

    $stmt = $conn->prepare(
        "SELECT * FROM examinations WHERE id = ? AND user_id = ?"
    );
    $stmt->bind_param("ii", $id, $user_id);
    $stmt->execute();
    $edit_exam = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

// Add examination
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["add"])) {

    $subject = trim($_POST["subject"]);
    $exam_date = $_POST["exam_date"];
    $start_time = $_POST["start_time"] ?: null;
    $venue = trim($_POST["venue"]) ?: null;

    if ($subject == "" || $exam_date == "") {
        $message = "Please enter subject and exam date.";
    } else {
        $stmt = $conn->prepare(
            "INSERT INTO examinations
            (user_id, subject, exam_date, start_time, venue)
            VALUES (?, ?, ?, ?, ?)"
        );

        $stmt->bind_param(
            "issss",
            $user_id,
            $subject,
            $exam_date,
            $start_time,
            $venue
        );

        if ($stmt->execute()) {
            $stmt->close();
            header("Location: examinations.php");
            exit;
        } else {
            $message = "Unable to add examination.";
        }

        $stmt->close();
    }
}

// Update examination
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["update"])) {

    $id = (int)$_POST["id"];
    $subject = trim($_POST["subject"]);
    $exam_date = $_POST["exam_date"];
    $start_time = $_POST["start_time"] ?: null;
    $venue = trim($_POST["venue"]) ?: null;

    if ($subject == "" || $exam_date == "") {
        $message = "Please enter subject and exam date.";
    } else {
        $stmt = $conn->prepare(
            "UPDATE examinations
             SET subject = ?, exam_date = ?, start_time = ?, venue = ?
             WHERE id = ? AND user_id = ?"
        );

        $stmt->bind_param(
            "ssssii",
            $subject,
            $exam_date,
            $start_time,
            $venue,
            $id,
            $user_id
        );

        if ($stmt->execute()) {
            $stmt->close();
            header("Location: examinations.php?updated=1");
            exit;
        } else {
            $message = "Unable to update examination.";
        }

        $stmt->close();
    }
}

// Delete examination
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["delete"])) {

    $id = (int)$_POST["id"];

    $stmt = $conn->prepare(
        "DELETE FROM examinations WHERE id = ? AND user_id = ?"
    );

    $stmt->bind_param("ii", $id, $user_id);
    $stmt->execute();
    $stmt->close();

    header("Location: examinations.php");
    exit;
}

// Success message
if (isset($_GET["updated"])) {
    $message = "Examination updated successfully!";
}

// Display examinations
$stmt = $conn->prepare(
    "SELECT id, subject, exam_date, start_time, venue
     FROM examinations
     WHERE user_id = ?
     ORDER BY exam_date ASC"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Examinations | Smart Student Planner</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', sans-serif;
        }

        body {
            background: linear-gradient(135deg, #fff0f5, #f0eaff, #eaf5ff);
            min-height: 100vh;
            padding: 35px 20px;
            color: #51445f;
        }

        .container {
            max-width: 1100px;
            margin: auto;
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
        }

        .header h1 {
            color: #c45d91;
            font-size: 32px;
            margin-bottom: 8px;
        }

        .header p {
            color: #82748e;
            font-size: 15px;
        }

        .card {
            background: rgba(255, 255, 255, 0.9);
            padding: 28px;
            border-radius: 18px;
            margin-bottom: 25px;
            box-shadow: 0 5px 20px rgba(150, 110, 160, 0.10);
        }

        .card h2 {
            color: #a65e9a;
            margin-bottom: 22px;
            font-size: 22px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 18px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            margin-bottom: 8px;
            font-weight: 600;
            color: #71617e;
        }

        input {
            padding: 13px;
            border: 1px solid #ead6eb;
            border-radius: 10px;
            outline: none;
            font-size: 14px;
            background: #fffaff;
            color: #51445f;
        }

        input:focus {
            border-color: #d28ac0;
            box-shadow: 0 0 5px rgba(210, 138, 192, 0.3);
        }

        .full-width {
            grid-column: 1 / -1;
        }

        .add-btn {
            background: #d98bbd;
            color: white;
            border: none;
            padding: 13px 25px;
            border-radius: 10px;
            cursor: pointer;
            font-size: 15px;
            font-weight: 600;
            transition: 0.3s;
        }

        .add-btn:hover {
            background: #bd6da5;
            transform: translateY(-2px);
        }

        .message {
            background: #ffe7ef;
            color: #a33c70;
            padding: 12px;
            border-radius: 10px;
            margin-bottom: 18px;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 650px;
        }

        th {
            background: #f3e6fa;
            color: #865d9b;
            padding: 15px;
            text-align: left;
        }

        td {
            padding: 15px;
            border-bottom: 1px solid #f0e5f1;
            color: #655a70;
        }

        tr:hover td {
            background: #fff8fc;
        }

        .delete-btn {
            background: #f7a5b5;
            color: white;
            border: none;
            padding: 9px 15px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
        }

        .delete-btn:hover {
            background: #e7839a;
        }

        .edit-btn {
            display: inline-block;
            background: #b9d9f5;
            color: #426b91;
            padding: 9px 15px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            margin-right: 5px;
        }

        .empty {
            text-align: center;
            padding: 25px;
            color: #96889e;
        }

        .back-btn {
            display: inline-block;
            background: #b9d9f5;
            color: #426b91;
            padding: 12px 22px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
            transition: 0.3s;
        }

        .back-btn:hover {
            background: #9fc9ed;
        }

        .cancel-btn {
            display: inline-block;
            background: #eee4f5;
            color: #805d91;
            padding: 13px 25px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
            margin-left: 8px;
        }

        @media (max-width: 600px) {
            body {
                padding: 20px 12px;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }

            .full-width {
                grid-column: auto;
            }

            .card {
                padding: 20px;
            }

            .header h1 {
                font-size: 26px;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <div class="header">
        <h1>📚 My Examinations</h1>
        <p>Plan your exams and stay prepared for success!</p>
    </div>

    <div class="card">

        <h2>
            <?php echo $edit_exam ? "✏️ Edit Examination" : "✨ Add New Examination"; ?>
        </h2>

        <?php if ($message != "") { ?>
            <div class="message">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php } ?>

        <?php if (isset($_GET["edit"]) && !$edit_exam) { ?>
            <div class="message">
                Examination not found.
            </div>
        <?php } else { ?>

        <form method="POST">

            <?php if ($edit_exam) { ?>
                <input type="hidden" name="id"
                       value="<?php echo $edit_exam["id"]; ?>">
            <?php } ?>

            <div class="form-grid">

                <div class="form-group">
                    <label>Subject Name</label>
                    <input
                        type="text"
                        name="subject"
                        placeholder="Enter subject name"
                        value="<?php echo htmlspecialchars($edit_exam["subject"] ?? ""); ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Exam Date</label>
                    <input
                        type="date"
                        name="exam_date"
                        value="<?php echo htmlspecialchars($edit_exam["exam_date"] ?? ""); ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Exam Time</label>
                    <input
                        type="time"
                        name="start_time"
                        value="<?php echo htmlspecialchars($edit_exam["start_time"] ?? ""); ?>"
                    >
                </div>

                <div class="form-group">
                    <label>Exam Hall / Venue</label>
                    <input
                        type="text"
                        name="venue"
                        placeholder="Enter exam venue"
                        value="<?php echo htmlspecialchars($edit_exam["venue"] ?? ""); ?>"
                    >
                </div>

                <div class="full-width">

                    <?php if ($edit_exam) { ?>

                        <button type="submit" name="update" class="add-btn">
                            Update Examination
                        </button>

                        <a href="examinations.php" class="cancel-btn">
                            Cancel
                        </a>

                    <?php } else { ?>

                        <button type="submit" name="add" class="add-btn">
                            + Add Examination
                        </button>

                    <?php } ?>

                </div>

            </div>

        </form>

        <?php } ?>

    </div>

    <div class="card">

        <h2>📝 My Examination List</h2>

        <div class="table-wrapper">

            <table>

                <tr>
                    <th>Subject</th>
                    <th>Exam Date</th>
                    <th>Exam Time</th>
                    <th>Venue</th>
                    <th>Action</th>
                </tr>

                <?php if ($result->num_rows > 0) { ?>

                    <?php while ($row = $result->fetch_assoc()) { ?>

                        <tr>

                            <td>
                                <?php echo htmlspecialchars($row["subject"]); ?>
                            </td>

                            <td>
                                <?php echo date("d M Y", strtotime($row["exam_date"])); ?>
                            </td>

                            <td>
                                <?php
                                echo !empty($row["start_time"])
                                    ? date("h:i A", strtotime($row["start_time"]))
                                    : "Not set";
                                ?>
                            </td>

                            <td>
                                <?php
                                echo !empty($row["venue"])
                                    ? htmlspecialchars($row["venue"])
                                    : "Not set";
                                ?>
                            </td>

                            <td>

                                <a
                                    href="examinations.php?edit=<?php echo $row["id"]; ?>"
                                    class="edit-btn"
                                >
                                    Edit
                                </a>

                                <form method="POST"
                                      style="display:inline;"
                                      onsubmit="return confirm('Are you sure you want to delete this examination?');">

                                    <input
                                        type="hidden"
                                        name="id"
                                        value="<?php echo $row["id"]; ?>"
                                    >

                                    <button
                                        type="submit"
                                        name="delete"
                                        class="delete-btn"
                                    >
                                        Delete
                                    </button>

                                </form>

                            </td>

                        </tr>

                    <?php } ?>

                <?php } else { ?>

                    <tr>
                        <td colspan="5" class="empty">
                            No examinations added yet. Add your first examination!
                        </td>
                    </tr>

                <?php } ?>

            </table>

        </div>

    </div>

    <a href="dashboard.php" class="back-btn">
        ← Back to Dashboard
    </a>

</div>

</body>
</html>

<?php
$stmt->close();
?>
