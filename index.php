<?php
// Version: 7.2 - Fixes a bug where the survey results toggle did not expand.

// Set up error reporting for debugging purposes
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start the session to manage user state and data
session_start();
// Set the timezone to Singapore for consistent timestamps
date_default_timezone_set('Asia/Singapore');

// Define global constants for file paths to make the code cleaner and more maintainable
define('CONFIG_PATH', __DIR__ . '/config/');
define('DATA_PATH', __DIR__ . '/data/');
define('ADMIN_PIN_FILE', CONFIG_PATH . 'admin-pin.json');

// --- START: Helper Functions ---
// These functions encapsulate common tasks to avoid code repetition and improve readability.

/**
 * Reads a JSON file, decodes its content, and returns the data.
 * Handles file existence and JSON decoding errors.
 *
 * @param string $filePath The full path to the JSON file.
 * @return array The decoded data, or an empty array on failure.
 */
function readJsonFile($filePath) {
    if (!file_exists($filePath)) {
        error_log("File not found: " . $filePath);
        return [];
    }
    $fileContent = file_get_contents($filePath);
    if ($fileContent === false) {
        error_log("Failed to read file: " . $filePath);
        return [];
    }
    $data = json_decode($fileContent, true);

    if (json_last_error() !== JSON_ERROR_NONE) {
        error_log("JSON Decode Error in " . $filePath . ": " . json_last_error_msg());
        return [];
    }
    return $data;
}

/**
 * Encodes an array into a JSON string and writes it to a file.
 *
 * @param string $filePath The full path to the JSON file.
 * @param array $data The data array to encode and save.
 * @return bool True on success, false on failure.
 */
function writeToJsonFile($filePath, $data) {
    // Use JSON_PRETTY_PRINT for human-readable formatting
    $jsonContent = json_encode($data, JSON_PRETTY_PRINT);
    if ($jsonContent === false) {
        error_log("JSON Encode Error: " . json_last_error_msg());
        return false;
    }
    file_put_contents($filePath, $jsonContent);
    return true;
}

/**
 * Displays a styled message page for errors, success messages, or information.
 * This is used instead of a simple alert to provide a better user experience.
 *
 * @param string $title The title for the message page.
 * @param string $message The HTML content of the message.
 * @param bool $isSuccess True for success messages, false for errors.
 * @param string|null $returnUrl An optional URL for a "Go Back" button.
 */
function displayMessagePage($title, $message, $isSuccess = false, $returnUrl = null) {
    $color = $isSuccess ? '#2e7d32' : '#d32f2f';
    $messageBoxClass = $isSuccess ? 'success' : '';
    $messageContent = $message;
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title><?= htmlspecialchars($title); ?></title>
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <!-- Load Montserrat font -->
        <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700&display=swap" rel="stylesheet">
        <style>
            body {
                /* Font change here */
                font-family: 'Montserrat', sans-serif;
                background-color: #f7f9fc;
                color: #333;
                line-height: 1.6;
                margin: 0;
                padding: 2em 1em;
                display: flex;
                justify-content: center;
                align-items: center;
                min-height: 100vh;
            }
            .message-box {
                background: #ffffff;
                padding: 3em;
                border-radius: 12px;
                box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
                max-width: 700px;
                width: 100%;
                text-align: center;
            }
            .message-box h1 {
                /* Font change here */
                font-family: 'Montserrat', sans-serif;
                font-size: 2.2em;
                color: <?= htmlspecialchars($color); ?>;
                margin-bottom: 0.5em;
            }
            .message-box a.button {
                display: inline-block;
                padding: 0.8em 1.5em;
                margin-top: 1.5em;
                background-color: #007bff;
                color: #fff;
                text-decoration: none;
                border-radius: 8px;
                transition: background-color 0.3s;
            }
            .message-box a.button:hover {
                background-color: #0056b3;
            }
        </style>
    </head>
    <body>
        <div class="message-box <?= htmlspecialchars($messageBoxClass); ?>">
            <h1><?= htmlspecialchars($title); ?></h1>
            <p><?= $messageContent; ?></p>
            <?php if ($returnUrl) { ?>
                <a href="<?= htmlspecialchars($returnUrl); ?>" class="button">Go Back to Admin Panel</a>
            <?php } ?>
        </div>
    </body>
    </html>
    <?php
    exit;
}

/**
 * Displays the admin login form.
 *
 * @param string $message An optional message to display (e.g., for login errors).
 */
function displayAdminLogin($message = '') {
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Admin Login</title>
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <!-- Load Montserrat font -->
        <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700&display=swap" rel="stylesheet">
        <style>
            body {
                /* Font change here */
                font-family: 'Montserrat', sans-serif;
                background-color: #f7f9fc;
                color: #333;
                line-height: 1.6;
                margin: 0;
                padding: 2em 1em;
                display: flex;
                justify-content: center;
                align-items: center;
                min-height: 100vh;
            }
            .login-container {
                background: #ffffff;
                padding: 3em;
                border-radius: 12px;
                box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
                max-width: 400px;
                width: 100%;
                text-align: center;
            }
            h1 {
                /* Font change here */
                font-family: 'Montserrat', sans-serif;
                font-size: 1.8em;
                margin-bottom: 1em;
                color: #0d47a1;
            }
            .form-control {
                width: 100%;
                padding: 0.75em;
                border: 1px solid #ddd;
                border-radius: 8px;
                font-size: 1em;
                margin-bottom: 1em;
                box-sizing: border-box; /* Ensures padding doesn't affect the width */
            }
            button[type="submit"] {
                width: 100%;
                padding: 0.75em; /* Match padding of the input field */
                font-size: 1.1em;
                background-color: #007bff;
                color: #fff;
                border: none;
                border-radius: 8px;
                cursor: pointer;
                transition: background-color 0.3s;
                box-sizing: border-box; /* Ensures the button matches the input width */
            }
            button[type="submit"]:hover { background-color: #0056b3; }
            .error { color: #d32f2f; margin-bottom: 1em; }
        </style>
    </head>
    <body>
        <div class="login-container">
            <h1>Admin Login</h1>
            <?php if ($message) { echo '<p class="error">' . htmlspecialchars($message) . '</p>'; } ?>
            <form method="POST" action="?page=<?= htmlspecialchars($_GET['page']); ?>">
                <input type="password" name="pin" class="form-control" placeholder="Enter PIN" required>
                <button type="submit">Log In</button>
            </form>
        </div>
    </body>
    </html>
    <?php
    exit;
}

/**
 * Checks if the user is authenticated as an admin.
 * If not, it displays the login form and handles the login attempt.
 */
function checkAdminAccess() {
    // Create a default PIN file if one doesn't exist
    if (!file_exists(ADMIN_PIN_FILE)) {
        $defaultPinHash = password_hash('1234', PASSWORD_DEFAULT);
        writeToJsonFile(ADMIN_PIN_FILE, ['pin' => $defaultPinHash]);
    }

    $adminPinData = readJsonFile(ADMIN_PIN_FILE);
    $currentPinHash = $adminPinData['pin'];

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pin'])) {
        if (password_verify($_POST['pin'], $currentPinHash)) {
            $_SESSION['is_admin_logged_in'] = true;
            header('Location: ?page=' . htmlspecialchars($_GET['page']));
            exit;
        } else {
            displayAdminLogin('Incorrect PIN. Please try again.');
        }
    }

    if (!isset($_SESSION['is_admin_logged_in']) || !$_SESSION['is_admin_logged_in']) {
        displayAdminLogin();
    }
}

// --- Main Logic ---

// Determine the current page based on the URL parameter, default to 'survey'
$page = isset($_GET['page']) ? $_GET['page'] : 'survey';
// Load all necessary configuration and data files
$surveyConfig = readJsonFile(CONFIG_PATH . 'survey-config.json');
$recipientsData = readJsonFile(CONFIG_PATH . 'recipients.json');
$resultsData = readJsonFile(DATA_PATH . 'survey-results.json');

// Check for admin access for specific pages
if ($page === 'results' || $page === 'recipients' || $page === 'settings') {
    checkAdminAccess();
}

/**
 * Renders the common HTML header and navigation for the admin pages.
 * @param string $title The title for the page.
 * @param string $currentPage The name of the current page for active link styling.
 */
function renderAdminHtmlStart($title, $currentPage) {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= htmlspecialchars($title); ?></title>
        <!-- Load Montserrat font -->
        <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700&display=swap" rel="stylesheet">
        <style>
            :root {
                --primary-color: #4A90E2;
                --background-color: #F8F9FA;
                --text-color: #343A40;
                --card-background: #FFFFFF;
                --border-color: #DEE2E6;
                --menu-color: #34495e;
                --menu-link-color: #ecf0f1;
                --menu-link-hover: #2c3e50;
            }
            body {
                /* Font change here */
                font-family: 'Montserrat', sans-serif;
                background-color: var(--background-color);
                color: var(--text-color);
                line-height: 1.6;
                margin: 0;
                padding: 0;
            }
            .admin-header {
                background-color: var(--menu-color);
                color: var(--menu-link-color);
                padding: 1rem 2rem;
                display: flex;
                justify-content: space-between;
                align-items: center;
                position: relative; /* Needed for absolute positioning of the nav menu */
            }
            .admin-header h1 {
                /* Font change here */
                font-family: 'Montserrat', sans-serif;
                font-size: 1.5rem;
                margin: 0;
            }
            .menu-toggle {
                display: block; /* Always show the hamburger menu icon */
                cursor: pointer;
                font-size: 2rem;
                line-height: 1;
                position: relative; /* Allow for z-index to bring to front */
                z-index: 10;
            }
            .admin-nav {
                display: none; /* Hide the menu by default */
                flex-direction: column;
                width: 100%;
                background-color: var(--menu-color);
                position: absolute;
                left: 0;
                top: 60px; /* Position below the header */
                padding: 1rem 0;
                box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            }
            .admin-nav.open {
                display: flex; /* Show the menu when the 'open' class is added by JS */
            }
            .admin-nav a {
                color: var(--menu-link-color);
                text-decoration: none;
                font-weight: 600;
                padding: 0.5rem 2rem;
                transition: background-color 0.3s;
            }
            .admin-nav a.active {
                 background-color: var(--menu-link-hover);
            }
            .admin-nav a:hover {
                background-color: var(--menu-link-hover);
            }
            .content-area {
                padding: 2rem;
                max-width: 900px;
                margin: 0 auto;
            }
            .container {
                background-color: var(--card-background);
                border-radius: 12px;
                box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
                padding: 2rem;
                display: flex;
                flex-direction: column;
                gap: 1.5rem;
            }
            h1.page-title {
                /* Font change here */
                font-family: 'Montserrat', sans-serif;
                font-size: 2.5rem;
                font-weight: 700;
                color: var(--primary-color);
                text-align: center;
                margin-top: 0;
                margin-bottom: 1rem;
            }
            h2 {
                /* Font change here */
                font-family: 'Montserrat', sans-serif;
                font-size: 1.5rem;
                font-weight: 600;
                color: var(--text-color);
                margin-top: 0;
            }
        </style>
        <script>
            // JavaScript to handle the mobile menu toggle functionality
            document.addEventListener('DOMContentLoaded', () => {
                const menuToggle = document.querySelector('.menu-toggle');
                const adminNav = document.querySelector('.admin-nav');
                if (menuToggle) {
                    menuToggle.addEventListener('click', () => {
                        // Toggles the 'open' class to show/hide the menu
                        adminNav.classList.toggle('open');
                    });
                }
            });
        </script>
    </head>
    <body>
        <div class="admin-header">
            <h1>Admin Panel</h1>
            <div class="menu-toggle">&#9776;</div>
            <div class="admin-nav">
                <a href="?page=recipients" class="<?= ($currentPage == 'recipients') ? 'active' : ''; ?>">Recipients</a>
                <a href="?page=results" class="<?= ($currentPage == 'results') ? 'active' : ''; ?>">Results</a>
                <a href="?page=settings" class="<?= ($currentPage == 'settings') ? 'active' : ''; ?>">Settings</a>
                <a href="?page=logout" class="<?= ($currentPage == 'logout') ? 'active' : ''; ?>">Logout</a>
            </div>
        </div>
        <div class="content-area">
    <?php
}

/**
 * Renders the closing HTML for the admin pages.
 */
function renderAdminHtmlEnd() {
    ?>
        </div>
    </body>
    </html>
    <?php
}


// --- Handle Page Rendering based on 'page' parameter ---
// This is the core routing logic for the application.
switch ($page) {
    case 'logout':
        // Destroy the session to log the user out
        session_destroy();
        header('Location: ?page=recipients'); // Redirect to recipients page after logout
        exit;
    case 'recipients':
        // Handle recipient addition form submission
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_recipient'])) {
            $name = htmlspecialchars($_POST['name']);
            $email = htmlspecialchars($_POST['email']);
            $newId = uniqid(); // Generate a unique ID for the new recipient

            // Create a new recipient data structure
            $recipientsData[$newId] = [
                'name' => $name,
                'email' => $email,
                'status' => 'pending',
                'access_log' => [],
                'completion_log' => null
            ];
            writeToJsonFile(CONFIG_PATH . 'recipients.json', $recipientsData);

            // Display a success message with the new survey URL
            $message = 'New recipient has been added. The survey URL is: <br><a href="index.php?id=' . $newId . '">' . 'index.php?id=' . $newId . '</a>';
            displayMessagePage('Recipient Added', $message, true, '?page=recipients');
        }
        // Render the HTML for the recipients admin page
        renderAdminHtmlStart('Recipients Admin', 'recipients');
        ?>
        <div class="container">
            <h1 class="page-title">Recipients Admin</h1>
            <h2>Add New Recipient</h2>
            <form method="POST">
                <div class="form-group">
                    <label for="name">Name:</label>
                    <input type="text" id="name" name="name" required>
                </div>
                <div class="form-group">
                    <label for="email">Email:</label>
                    <input type="email" id="email" name="email" required>
                </div>
                <button type="submit" name="add_recipient">Add Recipient</button>
            </form>
            <h2>Recipients List</h2>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Status</th>
                        <th>Survey URL</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recipientsData as $id => $recipient) { ?>
                        <tr>
                            <td><?= htmlspecialchars($id); ?></td>
                            <td><?= htmlspecialchars($recipient['name']); ?></td>
                            <td><?= htmlspecialchars($recipient['email']); ?></td>
                            <td>
                                <?php
                                $status = htmlspecialchars($recipient['status']);
                                $statusClass = 'status-default';
                                if ($status === 'pending') { $statusClass = 'status-pending'; }
                                if ($status === 'accessed') { $statusClass = 'status-accessed'; }
                                if ($status === 'completed') { $statusClass = 'status-completed'; }
                                ?>
                                <span class="<?= $statusClass; ?>"><?= ucfirst($status); ?></span>
                            </td>
                            <td><a href="index.php?id=<?= htmlspecialchars($id); ?>">index.php?id=<?= htmlspecialchars($id); ?></a></td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
        <style>
            table { width: 100%; border-collapse: collapse; margin-top: 1.5em; }
            th, td { border: 1px solid var(--border-color); padding: 0.8em; text-align: left; word-wrap: break-word; }
            th { background-color: #f2f2f2; }
            tr:nth-child(even) { background-color: #f9f9f9; }
            .status-pending { color: orange; font-weight: bold; }
            .status-accessed { color: #007bff; font-weight: bold; }
            .status-completed { color: green; font-weight: bold; }
            .status-default { color: #555; }
            form { margin-top: 2em; }
            input[type="text"], input[type="email"], input[type="password"] {
                width: calc(100% - 1em); padding: 0.75em; margin-bottom: 1em; border: 1px solid #ccc; border-radius: 4px;
            }
            button { padding: 0.8em 1.5em; background-color: #2e7d32; color: #fff; border: none; border-radius: 4px; cursor: pointer; }
            .form-group { margin-bottom: 1em; }
        </style>
        <?php
        renderAdminHtmlEnd();
        break;

    case 'results':
        // Calculate the Net Promoter Score (NPS)
        $promoters = 0;
        $detractors = 0;
        $totalResponses = 0;
        $npsScore = 'N/A';

        // Iterate through all results to find answers to the NPS question type
        foreach ($resultsData as $result) {
            foreach ($result['answers'] as $questionId => $answer) {
                if (isset($surveyConfig['questions'][$questionId]) && ($surveyConfig['questions'][$questionId]['type'] === 'nps')) {
                    $totalResponses++;
                    $score = intval($answer);
                    if ($score >= 9) {
                        $promoters++;
                    } else if ($score <= 6) {
                        $detractors++;
                    }
                }
            }
        }
        
        // Calculate the final NPS score if there are responses
        if ($totalResponses > 0) {
            $promotersPercentage = ($promoters / $totalResponses) * 100;
            $detractorsPercentage = ($detractors / $totalResponses) * 100;
            $npsScore = round($promotersPercentage - $detractorsPercentage);
        }
        
        // Render the HTML for the survey results page
        renderAdminHtmlStart('Survey Results', 'results');
        ?>
        <style>
            .container {
                gap: 2rem;
            }
            #nps-section {
                text-align: center;
                padding: 2rem;
                background-color: var(--primary-color);
                color: white;
                border-radius: 12px;
                box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
                margin-bottom: 2rem;
            }
            #nps-section h2 {
                color: white;
                font-size: 2rem;
                margin-bottom: 0.5rem;
            }
            #nps-score {
                font-size: 4rem;
                font-weight: 700;
                margin: 0;
                color: #50E3C2;
            }
            #nps-description {
                font-size: 1rem;
                font-style: italic;
                opacity: 0.8;
                margin-top: 0.5rem;
            }
            .submission-card {
                background: #fdfefe;
                border: 1px solid var(--border-color);
                border-radius: 8px;
                padding: 1.5em;
                margin-bottom: 1.5em;
            }
            .submission-header {
                display: flex;
                justify-content: space-between;
                align-items: center;
                cursor: pointer;
                padding-bottom: 0.5em;
                margin-bottom: 0.5em;
            }
            .submission-header h3 {
                margin: 0;
                color: #0d47a1;
                font-size: 1.2em;
            }
            .toggle-btn {
                font-size: 1.5em;
                background: none;
                border: none;
                cursor: pointer;
                color: #0d47a1;
            }
            .submission-details {
                font-size: 0.9em;
                color: #777;
            }
            .answers-list {
                list-style-type: none;
                padding: 0;
                display: none; /* Initially hidden */
                border-top: 1px solid #eee;
                padding-top: 1em;
            }
            .answers-list.expanded {
                display: block; /* New class to show the list */
            }
            .answers-list li {
                margin-bottom: 1em;
            }
            .answers-list strong {
                color: #555;
                display: block;
                margin-bottom: 0.2em;
            }
        </style>
        <div class="container">
            <h1 class="page-title">Survey Results</h1>
            
            <div id="nps-section">
                <h2>Net Promoter Score</h2>
                <p id="nps-score"><?= htmlspecialchars($npsScore); ?></p>
                <p id="nps-description">Based on <?= htmlspecialchars($totalResponses); ?> response(s) to the NPS question.</p>
            </div>

            <?php if (empty($resultsData)) { ?>
                <p>No survey results have been submitted yet.</p>
            <?php } else {
                foreach ($resultsData as $result) {
                    $recipientName = $recipientsData[$result['recipient_id']]['name'] ?? 'Unknown Recipient';
                    ?>
                    <div class="submission-card">
                        <div class="submission-header">
                            <h3><?= htmlspecialchars($recipientName); ?></h3>
                            <button class="toggle-btn" data-toggle-target="answers-<?= htmlspecialchars($result['recipient_id']); ?>">
                                +
                            </button>
                        </div>
                        <div class="submission-details">
                            Submitted on: <?= date('F j, Y, g:i a', strtotime($result['timestamp'])); ?><br>
                            Recipient ID: <?= htmlspecialchars($result['recipient_id']); ?>
                        </div>
                        <ul class="answers-list" id="answers-<?= htmlspecialchars($result['recipient_id']); ?>">
                            <?php foreach ($result['answers'] as $questionId => $answer) {
                                $questionText = $surveyConfig['questions'][$questionId]['text'] ?? 'Unknown Question';
                                $displayAnswer = '';
                                if (is_array($answer)) {
                                    $displayAnswer = implode(', ', array_map('htmlspecialchars', $answer));
                                } else {
                                    $displayAnswer = htmlspecialchars($answer);
                                }
                            ?>
                                <li>
                                    <strong><?= htmlspecialchars($questionText); ?>:</strong>
                                    <p><?= nl2br($displayAnswer); ?></p>
                                </li>
                            <?php } ?>
                        </ul>
                    </div>
                <?php }
            } ?>
        </div>
        <script>
            // JavaScript for toggling the collapsible results view
            document.addEventListener('DOMContentLoaded', () => {
                const toggleButtons = document.querySelectorAll('.toggle-btn');
                toggleButtons.forEach(button => {
                    button.addEventListener('click', () => {
                        const targetId = button.dataset.toggleTarget;
                        const targetElement = document.getElementById(targetId);
                        if (targetElement) {
                            // Toggle the 'expanded' class
                            const isExpanded = targetElement.classList.toggle('expanded');
                            // Update the button text based on the presence of the class
                            button.textContent = isExpanded ? '—' : '+';
                        }
                    });
                });
            });
        </script>
        <?php
        renderAdminHtmlEnd();
        break;

    case 'settings':
        // Handle PIN change form submission
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_pin'])) {
            $newPin = htmlspecialchars($_POST['new_pin']);
            if (empty($newPin)) {
                displayMessagePage('Error', 'PIN cannot be empty.');
            }
            $newPinHash = password_hash($newPin, PASSWORD_DEFAULT);
            writeToJsonFile(ADMIN_PIN_FILE, ['pin' => $newPinHash]);
            displayMessagePage('PIN Changed', 'The admin PIN has been successfully changed.', true, '?page=settings');
        }
        // Render the HTML for the admin settings page
        renderAdminHtmlStart('Admin Settings', 'settings');
        ?>
        <style>
            form { margin-top: 2em; }
            input[type="text"], input[type="email"], input[type="password"] {
                width: calc(100% - 1em); padding: 0.75em; margin-bottom: 1em; border: 1px solid #ccc; border-radius: 4px;
            }
            button { padding: 0.8em 1.5em; background-color: #2e7d32; color: #fff; border: none; border-radius: 4px; cursor: pointer; }
            .form-group { margin-bottom: 1em; }
        </style>
        <div class="container">
            <h1 class="page-title">Admin Settings</h1>
            <h2>Change Admin PIN</h2>
            <form method="POST">
                <div class="form-group">
                    <label for="new_pin">New PIN:</label>
                    <input type="password" id="new_pin" name="new_pin" placeholder="Enter new PIN" required>
                </div>
                <button type="submit" name="change_pin">Change PIN</button>
            </form>
        </div>
        <?php
        renderAdminHtmlEnd();
        break;

    case 'survey':
    default:
        // Handle the main survey logic for respondents
        if (!isset($_GET['id'])) {
            displayMessagePage('Error', 'Survey ID not provided.');
        }

        $recipientId = htmlspecialchars($_GET['id']);
        if (!isset($recipientsData[$recipientId])) {
            displayMessagePage('Error', 'Invalid survey ID.');
        }

        $recipient = $recipientsData[$recipientId];

        // Check if the survey is already completed
        if ($recipient['status'] === 'completed') {
            displayMessagePage('Already Completed', 'You have already completed this survey.');
        }

        // Update status to 'accessed' if it's currently 'pending'
        if ($recipient['status'] === 'pending') {
            $recipientsData[$recipientId]['status'] = 'accessed';
            $recipientsData[$recipientId]['access_log'][] = date('c');
            writeToJsonFile(CONFIG_PATH . 'recipients.json', $recipientsData);
        }

        // Handle form submission and navigation
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $currentAnswers = [];
            // Filter $_POST data to only include valid question IDs
            $questionsOnPage = $surveyConfig['pages'][$_SESSION['current_page_index']]['questions'];
            foreach ($_POST as $key => $value) {
                if (in_array($key, $questionsOnPage)) {
                    $currentAnswers[$key] = $value;
                }
            }
            
            // Merge current answers with existing session data
            $_SESSION['survey_answers_' . $recipientId] = array_merge(
                $_SESSION['survey_answers_' . $recipientId] ?? [],
                $currentAnswers
            );
            
            if (isset($_POST['final_submit'])) {
                // Handle final survey submission
                $resultsData[] = [
                    'timestamp' => date('c'),
                    'recipient_id' => $recipientId,
                    'answers' => $_SESSION['survey_answers_' . $recipientId]
                ];
                writeToJsonFile(DATA_PATH . 'survey-results.json', $resultsData);
    
                $recipientsData[$recipientId]['status'] = 'completed';
                $recipientsData[$recipientId]['completion_log'] = date('c');
                writeToJsonFile(CONFIG_PATH . 'recipients.json', $recipientsData);
    
                // Clear session data for this survey
                unset($_SESSION['survey_answers_' . $recipientId]);
                unset($_SESSION['navigation_history']);

                displayMessagePage('Thank You', 'Your feedback has been successfully submitted.', true);

            } else if (isset($_POST['back_action'])) {
                 // Back navigation logic
                if (isset($_SESSION['navigation_history']) && count($_SESSION['navigation_history']) > 0) {
                    $previousPage = array_pop($_SESSION['navigation_history']);
                    header('Location: ?id=' . urlencode($recipientId) . '&p=' . $previousPage);
                    exit;
                } else {
                    header('Location: ?id=' . urlencode($recipientId) . '&p=0');
                    exit;
                }
            } else {
                // Next page navigation logic
                $currentPageIndex = $_SESSION['current_page_index'] ?? 0;
                $allPages = $surveyConfig['pages'];
                
                // Add current page to history for back button functionality
                if (!isset($_SESSION['navigation_history'])) {
                    $_SESSION['navigation_history'] = [];
                }
                array_push($_SESSION['navigation_history'], $currentPageIndex);

                $nextPageIndex = $currentPageIndex + 1;
                $questionIdsOnCurrentPage = $allPages[$currentPageIndex]['questions'];
                
                // Check for skip logic on the first question of the current page
                if (isset($questionIdsOnCurrentPage[0])) {
                    $questionId = $questionIdsOnCurrentPage[0]; 
                    $answer = isset($currentAnswers[$questionId]) ? $currentAnswers[$questionId] : null;

                    if ($answer !== null && isset($surveyConfig['questions'][$questionId]['validation']['skip_logic'])) {
                        $skipLogic = $surveyConfig['questions'][$questionId]['validation']['skip_logic'];
                        foreach ($skipLogic as $range => $targetPageId) {
                            $rangeParts = explode('-', $range);
                            if (count($rangeParts) == 2) {
                                if ($answer >= $rangeParts[0] && $answer <= $rangeParts[1]) {
                                    $targetPageIndex = array_search($targetPageId, array_column($allPages, 'id'));
                                    if ($targetPageIndex !== false) {
                                        $nextPageIndex = $targetPageIndex;
                                    }
                                    break;
                                }
                            }
                        }
                    }
                }
                
                header('Location: ?id=' . urlencode($recipientId) . '&p=' . $nextPageIndex);
                exit;
            }
        }
        
        // Render the survey page based on the current page index
        $currentPageIndex = isset($_GET['p']) ? intval($_GET['p']) : 0;
        $_SESSION['current_page_index'] = $currentPageIndex;
        
        $allPages = $surveyConfig['pages'];
        $totalPages = count($allPages);

        if ($currentPageIndex >= $totalPages) {
            displayMessagePage('Thank You', 'Your feedback has been successfully submitted.', true);
        }

        $currentPage = $allPages[$currentPageIndex] ?? null;

        if (!$currentPage) {
            displayMessagePage('Error', 'Invalid survey page.');
        }
        
        $currentQuestionIds = $currentPage['questions'];
        $questionsToRender = [];
        foreach($currentQuestionIds as $qId) {
            if(isset($surveyConfig['questions'][$qId])) {
                $questionsToRender[] = $surveyConfig['questions'][$qId] + ['id' => $qId];
            }
        }
        
        // Retrieve previously saved answers from the session to pre-populate form fields
        $currentAnswers = $_SESSION['survey_answers_' . $recipientId] ?? [];

        ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title><?= htmlspecialchars($surveyConfig['title']); ?></title>
            <!-- Load Montserrat font -->
            <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700&display=swap" rel="stylesheet">
            <style>
                body {
                    /* Font change here */
                    font-family: 'Montserrat', sans-serif;
                    background-color: #f7f9fc;
                    color: #333;
                    line-height: 1.6;
                    margin: 0;
                    padding: 2em 1em;
                    display: flex;
                    justify-content: center;
                    align-items: center;
                    min-height: 100vh;
                }
                .survey-container {
                    background: #ffffff;
                    padding: 3em;
                    border-radius: 12px;
                    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
                    max-width: 700px;
                    width: 100%;
                    text-align: left;
                }
                h1 {
                    /* Font change here */
                    font-family: 'Montserrat', sans-serif;
                    font-size: 2.2em;
                    color: #0d47a1;
                    text-align: center;
                    margin-bottom: 0.5em;
                }
                h2 {
                    /* Font change here */
                    font-family: 'Montserrat', sans-serif;
                    font-size: 1.4em;
                    color: #444;
                    margin-top: 2em;
                    margin-bottom: 1em;
                    border-bottom: 2px solid #e0e0e0;
                    padding-bottom: 0.5em;
                }
                .intro-text { text-align: left; }
                .question { margin-bottom: 2.5em; }
                .form-control, .form-select {
                    width: 100%; padding: 0.75em; border: 1px solid #ddd; border-radius: 8px; font-size: 1em; transition: border-color 0.3s;
                    /* Font change here */
                    font-family: 'Montserrat', sans-serif;
                }
                .form-control:focus, .form-select:focus { border-color: #007bff; outline: none; box-shadow: 0 0 5px rgba(0, 123, 255, 0.2); }
                .buttons-container {
                    display: flex; justify-content: space-between; gap: 1em; margin-top: 3em;
                }
                .buttons-container button {
                    flex: 1; padding: 1em; font-size: 1.1em; border: none; border-radius: 8px; cursor: pointer; transition: background-color 0.3s, transform 0.2s;
                    font-weight: bold;
                }
                #backButton {
                    background-color: #6c757d; color: #fff;
                }
                #backButton:hover { background-color: #5a6268; transform: translateY(-2px); }
                #nextButton {
                    background-color: #007bff; color: #fff;
                }
                #nextButton:hover { background-color: #0056b3; transform: translateY(-2px); }
                .form-check { margin-bottom: 0.5em; }
                .error-message { color: #d32f2f; font-size: 0.9em; margin-top: 0.5em; }
                table { width: 100%; border-collapse: collapse; }
                th, td { border: 1px solid #e0e0e0; padding: 1em; text-align: center; }
                th { background-color: #fafafa; }
                .nps-options {
                    display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; margin-top: 1.5em; user-select: none;
                    gap: 0.5em;
                }
                .nps-box-container {
                    position: relative; width: calc(100% / 11 - 0.5em); text-align: center;
                }
                .nps-box {
                    display: block; width: 100%; aspect-ratio: 1 / 1; line-height: 0; position: relative; border: 1px solid #ccc; border-radius: 8px; cursor: pointer; transition: transform 0.2s, box-shadow 0.2s; font-weight: bold; color: #555; background-color: #f9f9f9;
                }
                .nps-box span {
                    position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); font-size: 1.1em;
                }
                .nps-box.selected {
                    border: 2px solid #0056b3;
                    box-shadow: 0 0 10px rgba(0, 123, 255, 0.6);
                    transform: scale(1.05);
                    color: white !important;
                }
                .nps-0-6 { background-color: #ff3b30; color: white !important; }
                .nps-7-8 { background-color: #ff9500; color: white !important; }
                .nps-9-10 { background-color: #4cd964; color: white !important; }
                .nps-labels {
                    display: flex; justify-content: space-between; margin-top: 0.5em; font-size: 0.9em; color: #666;
                }
                .nps-label-left { text-align: left; }
                .nps-label-right { text-align: right; }
                .error-summary {
                    background-color: #ffebee; color: #c62828; border: 1px solid #c62828; padding: 1em; border-radius: 8px; margin-bottom: 2em; display: none;
                }
            </style>
        </head>
        <body>
            <div class="survey-container">
                <div id="error-summary" class="error-summary" role="alert">
                    Please correct the following errors before submitting.
                </div>
                <h1><?= htmlspecialchars($surveyConfig['title']); ?></h1>
                <?php if ($surveyConfig['show_greeting']) { ?>
                    <p class="intro-text">Hello, <?= htmlspecialchars($recipient['name']); ?></p>
                <?php } ?>
                <form id="surveyForm" method="POST">
                    <?php foreach ($questionsToRender as $question) {
                        // The question ID is now the key from the associative array, not a redundant inner key.
                        $questionId = htmlspecialchars($question['id']);
                        $questionText = htmlspecialchars($question['text']);
                        $questionType = htmlspecialchars($question['type']);
                        $answerValue = $currentAnswers[$questionId] ?? null; // Get the saved answer
                    ?>
                        <div class="question" data-question-id="<?= $questionId; ?>" data-question-type="<?= $questionType; ?>">
                            <h2><?= $questionText; ?></h2>
                            <?php switch ($questionType) {
                                case 'free-text': ?>
                                    <textarea name="<?= $questionId; ?>" class="form-control" rows="4"><?= htmlspecialchars($answerValue ?? ''); ?></textarea>
                                    <?php break;
                                case 'radio-button':
                                    foreach ($question['options'] as $option) {
                                        $optionValue = htmlspecialchars($option); ?>
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="<?= $questionId; ?>" id="<?= $questionId; ?>-<?= $optionValue; ?>" value="<?= $optionValue; ?>"
                                                <?= ($answerValue === $optionValue) ? 'checked' : ''; ?>>
                                            <label class="form-check-label" for="<?= $questionId; ?>-<?= $optionValue; ?>"><?= $optionValue; ?></label>
                                        </div>
                                    <?php }
                                    break;
                                case 'checkbox':
                                    if (!is_array($answerValue)) { $answerValue = []; }
                                    foreach ($question['options'] as $option) {
                                        $optionValue = htmlspecialchars($option); ?>
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="<?= $questionId; ?>[]" id="<?= $questionId; ?>-<?= $optionValue; ?>" value="<?= $optionValue; ?>"
                                                <?= in_array($optionValue, $answerValue) ? 'checked' : ''; ?>>
                                            <label class="form-check-label" for="<?= $questionId; ?>-<?= $optionValue; ?>"><?= $optionValue; ?></label>
                                        </div>
                                    <?php }
                                    break;
                                case 'dropdown': ?>
                                    <select name="<?= $questionId; ?>" class="form-select">
                                        <option value="">Select an option...</option>
                                        <?php foreach ($question['options'] as $option) {
                                            $optionValue = htmlspecialchars($option); ?>
                                            <option value="<?= $optionValue; ?>" <?= ($answerValue === $optionValue) ? 'selected' : ''; ?>><?= $optionValue; ?></option>
                                        <?php } ?>
                                    </select>
                                    <?php break;
                                case 'multi-dimension-select': ?>
                                    <table class="table">
                                        <thead><tr><th></th>
                                            <?php foreach ($question['columns'] as $column) { ?>
                                                <th><?= htmlspecialchars($column); ?></th>
                                            <?php } ?>
                                        </tr></thead>
                                        <tbody>
                                            <?php foreach ($question['rows'] as $row) { ?>
                                                <tr><td><?= htmlspecialchars($row); ?></td>
                                                    <?php foreach ($question['columns'] as $col) { ?>
                                                        <td>
                                                            <input type="radio" name="<?= $questionId; ?>[<?= htmlspecialchars($row); ?>]" value="<?= htmlspecialchars($col); ?>"
                                                                <?= (isset($answerValue[$row]) && $answerValue[$row] === $col) ? 'checked' : ''; ?>>
                                                        </td>
                                                    <?php } ?>
                                                </tr>
                                            <?php } ?>
                                        </tbody>
                                    </table>
                                    <?php break;
                                case 'nps':
                                case 'csat': ?>
                                    <div class="nps-options">
                                        <?php foreach ($question['options'] as $option) {
                                            $optionValue = htmlspecialchars($option); ?>
                                            <input type="radio" name="<?= $questionId; ?>" id="<?= $questionId; ?>-<?= $optionValue; ?>" value="<?= $optionValue; ?>" class="nps-radio" style="display: none;" <?= ($answerValue == $optionValue) ? 'checked' : ''; ?>>
                                            <label for="<?= $questionId; ?>-<?= $optionValue; ?>" class="nps-box-container">
                                                <div class="nps-box <?php
                                                    if ($optionValue >= 0 && $optionValue <= 6) { echo 'nps-0-6'; }
                                                    else if ($optionValue >= 7 && $optionValue <= 8) { echo 'nps-7-8'; }
                                                    else if ($optionValue >= 9 && $optionValue <= 10) { echo 'nps-9-10'; }
                                                    echo ($answerValue == $optionValue) ? ' selected' : '';
                                                ?>"><span><?= $optionValue; ?></span></div>
                                            </label>
                                        <?php } ?>
                                    </div>
                                    <div class="nps-labels">
                                        <span class="nps-label-left">Not at all likely</span>
                                        <span class="nps-label-right">Extremely likely</span>
                                    </div>
                                    <?php break;
                            } ?>
                        </div>
                    <?php } ?>
                    <div class="buttons-container">
                         <?php if (isset($_SESSION['navigation_history']) && count($_SESSION['navigation_history']) > 0) { ?>
                            <button type="submit" id="backButton" name="back_action">Back</button>
                        <?php } ?>
                        <?php if ($currentPageIndex < $totalPages - 1) { ?>
                            <button type="submit" id="nextButton">Next</button>
                        <?php } else { ?>
                            <button type="submit" id="nextButton" name="final_submit">Submit</button>
                        <?php } ?>
                    </div>
                </form>
            </div>
            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    const surveyForm = document.getElementById('surveyForm');
                    const surveyConfig = <?php echo json_encode($surveyConfig['questions']); ?>;
                    const errorSummary = document.getElementById('error-summary');
                    
                    const npsButtons = document.querySelectorAll('.nps-box');
                    npsButtons.forEach(button => {
                        button.addEventListener('click', () => {
                            const parentContainer = button.closest('.nps-options');
                            parentContainer.querySelectorAll('.nps-box').forEach(box => {
                                box.classList.remove('selected');
                            });
                            button.classList.add('selected');
                            const radioInput = document.getElementById(button.closest('label').getAttribute('for'));
                            if (radioInput) {
                                radioInput.checked = true;
                            }
                        });
                    });

                    surveyForm.addEventListener('submit', function(event) {
                        if (event.submitter && event.submitter.name === 'back_action') {
                            return;
                        }

                        let allValid = true;
                        let firstInvalidElement = null;
                        
                        const currentQuestions = Array.from(document.querySelectorAll('.question'));

                        currentQuestions.forEach(questionDiv => {
                            const questionId = questionDiv.dataset.questionId;
                            const questionType = questionDiv.dataset.questionType;
                            let isValid = true;
                            let errorMessage = '';

                            const inputs = questionDiv.querySelectorAll(`[name^="${questionId}"]`);
                            const config = surveyConfig[questionId];
                            
                            if (!config) { return; }

                            if (config.validation && config.validation.required) {
                                if (questionType === 'free-text' || questionType === 'dropdown') {
                                    if (inputs.length > 0 && inputs[0].value.trim() === '') {
                                        isValid = false;
                                        errorMessage = `This field is required.`;
                                    }
                                } else if (questionType === 'radio-button' || questionType === 'nps' || questionType === 'csat') {
                                    const isChecked = Array.from(inputs).some(input => input.checked);
                                    if (!isChecked) {
                                        isValid = false;
                                        errorMessage = `This field is required.`;
                                    }
                                } else if (questionType === 'multi-dimension-select') {
                                    const allRowsAnswered = Array.from(new Set(Array.from(inputs).map(input => input.name))).every(rowName => {
                                        return document.querySelector(`input[name="${rowName}"]:checked`);
                                    });
                                    if (!allRowsAnswered) {
                                        isValid = false;
                                        errorMessage = `All rows in this table must be rated.`;
                                    }
                                }
                                if (questionType === 'checkbox') {
                                    const checkedCount = document.querySelectorAll(`input[name^="${questionId}"]:checked`).length;
                                    const minSelection = config.validation.min_selection;
                                    const maxLength = config.validation.max_selection;

                                    if (minSelection && checkedCount < minSelection) {
                                        isValid = false;
                                        errorMessage = `Please select at least ${minSelection} option(s).`;
                                    }
                                    if (maxLength && checkedCount > maxLength) {
                                        isValid = false;
                                        errorMessage = `Please select no more than ${maxLength} option(s).`;
                                    }
                                }
                            }
                            
                            if (questionType === 'free-text' && isValid) {
                                const textInput = inputs[0].value.trim();
                                const minLength = config.validation.min_length;
                                const maxLength = config.validation.max_length;
                                if (minLength && textInput.length < minLength) {
                                    isValid = false;
                                    errorMessage = `Please enter at least ${minLength} characters.`;
                                }
                                if (maxLength && textInput.length > maxLength) {
                                    isValid = false;
                                    errorMessage = `Please enter no more than ${maxLength} characters.`;
                                }
                            }

                            const existingError = questionDiv.querySelector('.error-message');
                            if (existingError) {
                                existingError.remove();
                            }
                            if (!isValid) {
                                allValid = false;
                                const errorDiv = document.createElement('div');
                                errorDiv.className = 'error-message';
                                errorDiv.textContent = errorMessage;
                                questionDiv.appendChild(errorDiv);

                                if (!firstInvalidElement) {
                                    firstInvalidElement = questionDiv;
                                }
                            }
                        });

                        if (!allValid) {
                            event.preventDefault();
                            errorSummary.style.display = 'block';
                            if (firstInvalidElement) {
                                firstInvalidElement.scrollIntoView({ behavior: 'smooth', block: 'start' });
                            }
                        } else {
                            errorSummary.style.display = 'none';
                        }
                    });
                });
            </script>
        </body>
        </html>
        <?php
        break;
}
?>
