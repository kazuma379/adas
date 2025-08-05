<?php
// Include your database connection
require 'student_connect.php';

// Database connection
$host = 'localhost';
$username = 'root';
$password = '';
$database = 'concern'; // Replace with your database name

$conn = new mysqli($host, $username, $password, $database);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Fetch concerns
$sql = "SELECT id, query_text, department, concern_image, submission_date FROM concern ORDER BY submission_date DESC";
$result = $conn->query($sql);

$concerns = [];

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $concerns[] = $row;
    }
}

// Return concerns as JSON if the request is made via AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax']) && $_POST['ajax'] === 'true') {
    header('Content-Type: application/json');
    echo json_encode($concerns);
    exit();
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/feather-icons/4.29.0/feather.min.js"></script>
    <style>
        /* Add the CSS code from your previous styling */
        /* General body styling */
body {
    margin: 0;
    font-family: Arial, sans-serif;
    background-color: #f4f4f4;
}

/* Sidebar styles */
.sidebar {
    position: fixed;
    top: 0;
    left: 0;
    width: 250px;
    height: 100%;
    background-color: #333;
    color: white;
    display: flex;
    flex-direction: column;
    transition: all 0.3s ease;
}

.sidebar.active {
    width: 70px;
}

.sidebar-toggle {
    background: none;
    border: none;
    color: white;
    padding: 15px;
    font-size: 20px;
    cursor: pointer;
}

.sidebar nav {
    margin-top: 20px;
    display: flex;
    flex-direction: column;
}

.nav-button {
    display: flex;
    align-items: center;
    padding: 10px 20px;
    color: white;
    text-decoration: none;
    border: none;
    background: none;
    cursor: pointer;
    font-size: 18px;
    transition: background 0.3s;
}

.nav-button:hover {
    background-color: #444;
}

.nav-button i {
    margin-right: 10px;
}

.logo {
    height: 80px;
    background-color: #222;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    font-weight: bold;
}

/* Main content styles */
.main-content {
    margin-left: 250px;
    padding: 20px;
    transition: margin-left 0.3s ease;
}

.main-content.active {
    margin-left: 70px;
}

.top-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 10px 20px;
    background-color: white;
    border-bottom: 1px solid #ddd;
}

.search-box {
    display: flex;
    align-items: center;
    background-color: #f4f4f4;
    padding: 5px 10px;
    border-radius: 5px;
    border: 1px solid #ddd;
}

.search-box i {
    margin-right: 5px;
    color: #888;
}

.search-box input {
    border: none;
    outline: none;
    background: none;
    font-size: 16px;
    color: #333;
}

.user-info {
    display: flex;
    align-items: center;
    gap: 10px;
}

.user-avatar {
    width: 40px;
    height: 40px;
    background-color: #ccc;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
}

.user-details {
    text-align: right;
}

.user-name {
    font-weight: bold;
}

.user-role {
    font-size: 12px;
    color: #666;
}

/* Content area */
.content-area {
    margin-top: 20px;
}

.concerns-list {
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.concern-item {
    background-color: white;
    padding: 15px;
    border-radius: 5px;
    border: 1px solid #ddd;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

.concern-item img {
    max-width: 100%;
    border-radius: 5px;
    margin-top: 10px;
}

.concern-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.concern-subject {
    font-size: 18px;
    font-weight: bold;
    margin: 0;
}

.status-badge {
    font-size: 12px;
    padding: 5px 10px;
    border-radius: 15px;
    background-color: #007bff;
    color: white;
    text-transform: uppercase;
    font-weight: bold;
}

/* Responsive design */
@media (max-width: 768px) {
    .sidebar {
        width: 70px;
    }

    .main-content {
        margin-left: 70px;
    }

    .sidebar.active {
        width: 0;
    }

    .main-content.active {
        margin-left: 0;
    }
}

    </style>
</head>
<body>
    <div class="sidebar" id="sidebar">
        <button class="sidebar-toggle" onclick="toggleSidebar()" title="Toggle Sidebar">
            <i data-feather="chevron-left" id="toggle-icon"></i>
        </button>
        <nav>
            <button class="nav-button">
                <i data-feather="bell"></i>
                Inbox
            </button>
        </nav>
    </div>

    <div class="main-content" id="main-content">
        <div class="top-bar">
            <div class="search-box">
                <i data-feather="search"></i>
                <input type="text" placeholder="Search concerns..." onkeyup="filterConcerns(this.value)">
            </div>
            <div class="user-info">
    <div class="user-avatar">
        <i data-feather="user"></i>
    </div>
    <div class="user-details">
        <a href="admin_profile.php" style="text-decoration: none; color: inherit;">
            <span class="user-name">Profile</span>
        </a>
        <span class="user-role">Administrator</span>
    </div>
</div>
        </div>
                <!-- Modal for displaying full message details -->
<div id="message-modal" class="modal" style="display: none;">
    <div class="modal-content">
        <span class="close-btn" onclick="closeModal()">&times;</span>
        <h3 id="message-subject"></h3>
        <p id="message-text"></p>
        <p id="message-date"></p>
        <div id="message-image-container"></div>
    </div>
</div>

        <div class="content-area">
            <div id="inbox" class="concerns-list"></div>
        </div>
    </div>
    <script>
        // JavaScript code from your previous logic
        feather.replace();

        // Toggle sidebar
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.getElementById('main-content');
            const toggleIcon = document.getElementById('toggle-icon');

            sidebar.classList.toggle('active');
            mainContent.classList.toggle('active');

            if (sidebar.classList.contains('active')) {
                toggleIcon.setAttribute('data-feather', 'chevron-right');
            } else {
                toggleIcon.setAttribute('data-feather', 'chevron-left');
            }
            feather.replace();
        }

        // Fetch concerns from the server
        async function fetchConcerns() {
            try {
                const response = await fetch('admin.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    body: 'ajax=true'
                });
                const concerns = await response.json();
                renderConcerns(concerns);
            } catch (error) {
                console.error('Error fetching concerns:', error);
            }
        }

        // Render concerns dynamically
        function renderConcerns(concerns) {
            const inboxElement = document.getElementById('inbox');
            inboxElement.innerHTML = concerns.map(concern => `
                <div class="concern-item">
                    <div class="concern-header">
                        <h3 class="concern-subject">${concern.query_text}</h3>
                        <span class="status-badge">${concern.department}</span>
                    </div>
                    <p>Submitted on: ${new Date(concern.submission_date).toLocaleString()}</p>
                    ${concern.concern_image ? `<img src="${concern.concern_image}" alt="Concern Image" style="max-width: 100%; border-radius: 0.5rem;">` : ''}
                </div>
            `).join('');
        }

        // Filter concerns by search
        function filterConcerns(query) {
            const concerns = document.querySelectorAll('.concern-item');
            concerns.forEach(concern => {
                const text = concern.textContent.toLowerCase();
                concern.style.display = text.includes(query.toLowerCase()) ? '' : 'none';
            });
        }

        // Fetch concerns on page load
        fetchConcerns();

        function sendQuery() {
    var queryText = document.getElementById("query-text").value.trim();
    var selectedConcern = document.getElementById("concerns").value;

    if (queryText === '') {
        alert("Please enter a query before sending.");
        return;
    }

    var formData = new FormData();
    formData.append("query_text", queryText);
    formData.append("concern_type", selectedConcern);

    fetch('submit_concern.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert("Query sent successfully!");
            closeModal();
        } else {
            alert("Error sending query: " + data.error);
        }
    })
    .catch(error => {
        console.error("Error:", error);
        alert("Failed to send query.");
    });
}
// Modify the renderConcerns function to make concerns expandable
function renderConcerns(concerns) {
    const inboxElement = document.getElementById('inbox');
    inboxElement.innerHTML = concerns.map(concern => `
        <div class="concern-item" onclick="toggleConcernDetails(${concern.id})">
            <div class="concern-header">
                <h3 class="concern-subject">${concern.query_text}</h3>
                <span class="status-badge">${concern.department}</span>
            </div>
            <div id="concern-details-${concern.id}" class="concern-details" style="display: none; margin-top: 10px;">
                <p>Submitted on: ${new Date(concern.submission_date).toLocaleString()}</p>
                ${concern.concern_image ? `<img src="${concern.concern_image}" alt="Concern Image" style="max-width: 100%; border-radius: 0.5rem;">` : ''}
            </div>
        </div>
    `).join('');
}

// Add a toggle function for concern details
function toggleConcernDetails(id) {
    const detailsElement = document.getElementById(`concern-details-${id}`);
    if (detailsElement) {
        detailsElement.style.display = detailsElement.style.display === 'none' ? 'block' : 'none';
    }
}
// Fetch concerns from the server
async function fetchConcerns() {
    try {
        const response = await fetch('admin.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: 'ajax=true'
        });
        const concerns = await response.json();
        renderConcerns(concerns);
    } catch (error) {
        console.error('Error fetching concerns:', error);
    }
}

// Render concerns dynamically
function renderConcerns(concerns) {
    const inboxElement = document.getElementById('inbox');
    inboxElement.innerHTML = concerns.map(concern => `
        <div class="concern-item" onclick="showFullMessage(${concern.id})">
            <div class="concern-header">
                <h3 class="concern-subject">${concern.query_text}</h3>
                <span class="status-badge">${concern.department}</span>
            </div>
        </div>
    `).join('');
}

// Show full message in modal
function showFullMessage(id) {
    const concern = concerns.find(concern => concern.id === id);

    // Update modal content
    document.getElementById('message-subject').innerText = concern.query_text;
    document.getElementById('message-text').innerText = concern.query_text;
    document.getElementById('message-date').innerText = `Submitted on: ${new Date(concern.submission_date).toLocaleString()}`;
    const imageContainer = document.getElementById('message-image-container');
    imageContainer.innerHTML = concern.concern_image ? `<img src="${concern.concern_image}" alt="Concern Image" style="max-width: 100%; border-radius: 0.5rem;">` : '';

    // Display modal
    document.getElementById('message-modal').style.display = 'block';
}

// Close the modal
function closeModal() {
    document.getElementById('message-modal').style.display = 'none';
}

    </script>

</body>
</html>
