<?php
require 'db_connect.php';
session_start();

// Redirect to login if not authenticated
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

// Get user info from database
$student_id = $_SESSION['user_id'];
try {
    $sql = "SELECT * FROM users WHERE StudentID = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$student_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        // User not found in database
        session_destroy();
        header("Location: index.php");
        exit();
    }
} catch (PDOException $e) {
    // Handle database errors
    die("Database error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ICCT Colleges</title>
    <link rel="stylesheet" href="student.css">
</head>
<body>
    <header>
        <img id="logo" src="logo.jpg" alt="ICCT College" onclick="goToAnnouncements()">
        <div class="hamburger" onclick="toggleSlideMenu()">
            <div></div>
            <div></div>
            <div></div>
        </div>
    </header>

    <div class="content">
        <div id="announcement-section" class="announcement">
            <h2>Welcome, <?php echo htmlspecialchars($user['Name']); ?>!</h2>
            <p>Student ID: <?php echo htmlspecialchars($user['StudentID']); ?></p>
            <p>Here are the latest announcements...</p>
        </div>

<div id="inbox-section" class="announcement" style="display:none;">
    <div class="inbox-header">
        <h2>Inbox</h2>
        <p>View responses to your concerns</p>
    </div>
    <div id="inbox-messages">
        <!-- Messages will be loaded here dynamically -->
        <div class="loading">Loading messages...</div>
    </div>
    <div style="text-align: center; margin-top: 20px;">
        <button onclick="loadInboxMessages()">Refresh Messages</button>
    </div>
</div>
        <div id="queries-section" class="queries" style="display:none;">
            <h2>Queries</h2>
            <p>No queries submitted yet.</p>
        </div>

        <div id="faqs-section" class="faqs" style="display:none;">
            <h2>Frequently Asked Questions (FAQs)</h2>
            <p>Here you will find answers to common questions about ICCT College.</p>
        </div>

        <div id="user-info-section" class="user-info" style="display:none;">
            <h2>User Profile</h2>
            <div class="profile-info">
                <p><strong>Student ID:</strong> <?php echo htmlspecialchars($user['StudentID']); ?></p>
                <p><strong>Name:</strong> <?php echo htmlspecialchars($user['Name']); ?></p>
                <p><strong>Role:</strong> <?php echo htmlspecialchars($user['Role']); ?></p>
            </div>
            <button onclick="showEditProfile()">Edit Profile</button>
        </div>

        <div id="query-modal" class="modal" style="display:none;">
            <div class="modal-content">
                <h3>Write your query</h3>
                <form action="submit_query.php" method="POST" enctype="multipart/form-data">
                    <!-- Added Student Information Display Box -->
                    <div class="student-info-box">
                        <p><strong>Student ID:</strong> <?php echo htmlspecialchars($user['StudentID']); ?></p>
                        <p><strong>Name:</strong> <?php echo htmlspecialchars($user['Name']); ?></p>
                    </div>
                    
                    <!-- Hidden fields to include student data in form submission -->
                    <input type="hidden" name="student_id" value="<?php echo htmlspecialchars($user['StudentID']); ?>">
                    <input type="hidden" name="student_name" value="<?php echo htmlspecialchars($user['Name']); ?>">
                    
                    <textarea id="query-text" name="query_text" placeholder="What is your concern?" rows="5"></textarea>
                    <br>
                    <label for="concerns">Select Concern:</label>
                    <select id="concerns" name="department">
                        <option value="Registrar">Registrar</option>
                        <option value="Academic Office">Academic Office</option>
                        <option value="Accounting">Accounting</option>
                        <option value="Guidance">Guidance</option>
                        <option value="Portal">Portal</option>
                        <option value="LMS">LMS</option>
                        <option value="Academic Coop">Academic Coop</option>
                        <option value="Admission">Admission</option>
                        <option value="Library">Library</option>
                    </select>
                    <br><br>
                    <input type="file" id="file-upload" name="concern_image">
                    <br/>
                    <button type="submit" onclick="return confirmSubmission()">Send</button>
                    <button type="button" onclick="closeModal()">Back</button>
                </form>
            </div>
        </div>

        <div id="edit-profile-modal" class="modal" style="display:none;">
            <div class="modal-content">
                <h3>Edit Profile</h3>
                <form action="update_profile.php" method="POST">
                    <div class="form-group">
                        <label for="name">Name</label>
                        <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($user['Name']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="current_password">Current Password</label>
                        <input type="password" id="current_password" name="current_password" placeholder="Enter current password">
                        <div class="password-strength">
                            <div class="strength-meter" id="current-strength-meter"></div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="new_password">New Password</label>
                        <input type="password" id="new_password" name="new_password" placeholder="Enter new password">
                        <div class="password-strength">
                            <div class="strength-meter" id="new-strength-meter"></div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">Confirm New Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm new password">
                        <div class="password-strength">
                            <div class="strength-meter" id="confirm-strength-meter"></div>
                        </div>
                    </div>
                    
                    <div class="button-group">
                        <button type="submit">Save Changes</button>
                        <button type="button" onclick="closeEditModal()">Cancel</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="plus-button" onclick="openQueryForm()">
            <div class="create-concern">
                Create concern <i class="edit-icon">&#9998;</i>
            </div>
        </div>
    </div>

    <div id="sliding-menu" class="sliding-menu">
        <div class="close-btn" onclick="closeSlideMenu()">×</div>
        <a href="#" onclick="showInbox()">Inbox</a>
        <a href="#" onclick="showQueries()">Queries</a>
        <a href="#" onclick="showAnnouncements()">Announcements</a>
        <a href="#" onclick="showFAQ()">FAQs</a>
        <a href="#" onclick="showUserInfo()">User Info</a>
        <a href="#" onclick="signOut()">Sign Out</a>
    </div>

    <script src="student.js"></script>
    <script>
        function goToAnnouncements() {
            document.getElementById('announcement-section').style.display = 'block';
            document.getElementById('inbox-section').style.display = 'none';
            document.getElementById('queries-section').style.display = 'none';
            document.getElementById('faqs-section').style.display = 'none';
            document.getElementById('user-info-section').style.display = 'none';
            document.querySelector('.plus-button').style.display = 'none';
        }

        function showInbox() {
            document.getElementById('announcement-section').style.display = 'none';
            document.getElementById('inbox-section').style.display = 'block';
            document.getElementById('queries-section').style.display = 'none';
            document.getElementById('faqs-section').style.display = 'none';
            document.getElementById('user-info-section').style.display = 'none';
            document.querySelector('.plus-button').style.display = 'none';
            closeSlideMenu();
            
            // Load inbox messages when the inbox is shown
            loadInboxMessages();
        }

        function showAnnouncements() {
            document.getElementById('announcement-section').style.display = 'block';
            document.getElementById('inbox-section').style.display = 'none';
            document.getElementById('queries-section').style.display = 'none';
            document.getElementById('faqs-section').style.display = 'none';
            document.getElementById('user-info-section').style.display = 'none';
            document.querySelector('.plus-button').style.display = 'none';
            closeSlideMenu();
        }

        function showQueries() {
            document.getElementById('announcement-section').style.display = 'none';
            document.getElementById('inbox-section').style.display = 'none';
            document.getElementById('queries-section').style.display = 'block';
            document.getElementById('faqs-section').style.display = 'none';
            document.getElementById('user-info-section').style.display = 'none';
            document.querySelector('.plus-button').style.display = 'block';
            closeSlideMenu();
        }

        function showFAQ() {
            document.getElementById('announcement-section').style.display = 'none';
            document.getElementById('inbox-section').style.display = 'none';
            document.getElementById('queries-section').style.display = 'none';
            document.getElementById('faqs-section').style.display = 'block';
            document.getElementById('user-info-section').style.display = 'none';
            document.querySelector('.plus-button').style.display = 'none';
            closeSlideMenu();
        }

        function showUserInfo() {
            document.getElementById('announcement-section').style.display = 'none';
            document.getElementById('inbox-section').style.display = 'none';
            document.getElementById('queries-section').style.display = 'none';
            document.getElementById('faqs-section').style.display = 'none';
            document.getElementById('user-info-section').style.display = 'block';
            document.querySelector('.plus-button').style.display = 'none';
            closeSlideMenu();
        }

        function toggleSlideMenu() {
            const menu = document.getElementById("sliding-menu");
            menu.style.right = "0px";
        }

        function closeSlideMenu() {
            const menu = document.getElementById("sliding-menu");
            menu.style.right = "-300px";
        }

        function openQueryForm() {
            document.getElementById("query-modal").style.display = "flex";
        }

        function closeModal() {
            document.getElementById("query-modal").style.display = "none";
            document.getElementById("query-text").value = ''; 
            document.getElementById("file-upload").value = '';
        }

        function showEditProfile() {
            document.getElementById("edit-profile-modal").style.display = "flex";
        }

        function closeEditModal() {
            document.getElementById("edit-profile-modal").style.display = "none";
        }

        function confirmSubmission() {
            var queryText = document.getElementById("query-text").value.trim();
            if (queryText === '') {
                alert("Please enter your query before submitting.");
                return false;
            }
            return confirm("Are you sure you want to submit this query?");
        }

        function signOut() {
            if (confirm("Are you sure you want to sign out?")) {
                window.location.href = "logout.php";
            }
        }
        

      
    </script>
</body>
</html>