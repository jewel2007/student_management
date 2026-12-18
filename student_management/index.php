<?php
session_start();

if (!isset($_SESSION['assignments'])) {
    $_SESSION['assignments'] = [
        ["id" => 1, "title" => "Comprog 1", "due_date" => "2026-12-18"],
    ];
}

$message = "";
$errors = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $title = trim($_POST['title'] ?? "");
    $dueDate = trim($_POST['due_date'] ?? "");

    if ($title === "") {
        $errors[] = "Please enter an assignment title.";
    }
    if ($dueDate === "") {
        $errors[] = "Please select a due date.";
    }

    if (!$errors) {
        $ids = array_column($_SESSION['assignments'], 'id');
        $newId = $ids ? max($ids) + 1 : 1;

        $_SESSION['assignments'][] = [
            "id" => $newId,
            "title" => htmlspecialchars($title, ENT_QUOTES, 'UTF-8'),
            "due_date" => $dueDate,
        ];
        $message = "Assignment added successfully!";
    }
}

if (isset($_GET['delete'])) {
    $deleteId = (int) $_GET['delete'];
    $_SESSION['assignments'] = array_values(array_filter(
        $_SESSION['assignments'],
        fn($assignment) => $assignment['id'] !== $deleteId
    ));
    header("Location: index.php");
    exit;
}

function formatDueDate($date) {
    $timestamp = strtotime($date);
    return $timestamp ? date("M j, Y", $timestamp) : $date;
}

function dateStatus($date) {
    $today = strtotime(date("Y-m-d"));
    $due = strtotime($date);
    if ($due < $today) {
        return "Overdue";
    }
    if ($due === $today) {
        return "Due today";
    }
    return "Upcoming";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TaskTally - Assignment Deadline Tracker</title>
    <style>
        :root {
            --page-blue: #15192f;
            --panel-blue: #1d2240;
            --field-blue: #15192c;
            --grid-blue: #353d78;
            --primary: #6878ef;
            --text: #f7f8ff;
            --muted: #bbc1d8;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            font-family: Arial, Helvetica, sans-serif;
            color: var(--text);
            background:
                linear-gradient(rgba(72, 83, 155, .12) 1px, transparent 1px),
                linear-gradient(90deg, rgba(72, 83, 155, .12) 1px, transparent 1px),
                #171a31;
            background-size: 108px 108px;
        }

        main {
            max-width: 760px;
            margin: 0 auto;
            padding: 40px 28px 70px;
        }

        .hero {
            text-align: center;
            padding: 36px 0 104px;
        }

        .hero h1 {
            margin: 0;
            color: #8495ff;
            font-size: clamp(48px, 9vw, 72px);
            line-height: 1;
            letter-spacing: 1px;
            text-shadow: 0 5px 0 rgba(45, 55, 135, .35);
        }

        .hero p {
            margin: 52px 0 0;
            color: #edf0ff;
            font-size: clamp(25px, 5vw, 38px);
        }

        h2 {
            margin: 0 0 48px;
            font-size: clamp(38px, 7vw, 54px);
            line-height: 1.05;
        }

        .add-form {
            margin-bottom: 104px;
        }

        .field {
            margin-bottom: 34px;
        }

        label {
            display: block;
            margin-bottom: 18px;
            font-size: 31px;
        }

        input {
            width: 100%;
            height: 78px;
            border: 0;
            border-radius: 3px;
            outline: none;
            background: #171a2e;
            color: white;
            font-size: 27px;
            padding: 0 28px;
            box-shadow: inset 0 0 0 1px rgba(107, 116, 180, .06);
        }

        input::placeholder {
            color: #777;
        }

        input[type="date"] {
            color-scheme: dark;
        }

        .submit-button {
            width: 100%;
            height: 72px;
            border: 0;
            border-radius: 11px;
            background: var(--primary);
            color: white;
            font-size: 25px;
            font-weight: 700;
            cursor: pointer;
        }

        .submit-button:hover {
            background: #7b89f6;
        }

        .notice {
            margin: 0 0 20px;
            color: #9ef0b6;
            font-size: 18px;
        }

        .errors {
            margin: 0 0 20px;
            color: #ff9a9a;
        }

        .summary {
            margin-top: 16px;
        }

        .summary h2 {
            margin-bottom: 38px;
        }

        .assignment-list {
            display: grid;
            gap: 14px;
        }

        .assignment-card {
            display: grid;
            grid-template-columns: 1fr auto;
            align-items: center;
            gap: 20px;
            padding: 22px 24px;
            border: 1px solid rgba(132, 149, 255, .18);
            background: rgba(21, 25, 44, .88);
        }

        .assignment-title {
            margin-bottom: 8px;
            font-size: 24px;
            font-weight: 700;
        }

        .assignment-meta {
            color: var(--muted);
            font-size: 17px;
        }

        .status {
            color: #9faaff;
            font-size: 15px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .delete-link {
            grid-column: 2;
            color: #ff8585;
            font-size: 14px;
            text-decoration: none;
        }

        .empty {
            color: var(--muted);
            font-size: 20px;
        }

        @media (max-width: 600px) {
            main {
                padding: 30px 12.5% 60px;
            }

            .hero {
                padding: 32px 0 90px;
            }

            .hero p {
                margin-top: 44px;
            }

            h2 {
                margin-bottom: 38px;
            }

            label {
                font-size: 27px;
            }

            input {
                height: 70px;
                font-size: 22px;
            }
        }
    </style>
</head>
<body>
    <main>
        <section class="hero">
            <h1>TaskTally</h1>
            <p>Assignment Deadline Tracker</p>
        </section>

        <section class="add-form">
            <h2>Add New Assignment</h2>

            <?php if ($message): ?>
                <p class="notice"><?php echo htmlspecialchars($message); ?></p>
            <?php endif; ?>

            <?php if ($errors): ?>
                <div class="errors">
                    <?php foreach ($errors as $error): ?>
                        <div><?php echo htmlspecialchars($error); ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="field">
                    <label for="title">Assignment Title</label>
                    <input id="title" name="title" type="text" placeholder="e.g. Comprog 1" required>
                </div>

                <div class="field">
                    <label for="due_date">Due Date</label>
                    <input id="due_date" name="due_date" type="date" required>
                </div>

                <button class="submit-button" type="submit">+ Add Assignment</button>
            </form>
        </section>

        <section class="summary">
            <h2>Assignment Summary</h2>
            <div class="assignment-list">
                <?php if (!$_SESSION['assignments']): ?>
                    <p class="empty">No assignments yet.</p>
                <?php endif; ?>

                <?php foreach ($_SESSION['assignments'] as $assignment): ?>
                    <article class="assignment-card">
                        <div>
                            <div class="assignment-title"><?php echo htmlspecialchars($assignment['title']); ?></div>
                            <div class="assignment-meta"><?php echo formatDueDate($assignment['due_date']); ?></div>
                        </div>
                        <span class="status"><?php echo dateStatus($assignment['due_date']); ?></span>
                        <a class="delete-link" href="?delete=<?php echo $assignment['id']; ?>" onclick="return confirm('Delete this assignment?')">Delete</a>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    </main>
</body>
</html>
