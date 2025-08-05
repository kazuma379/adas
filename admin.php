<?php
// Include your database connection
require 'student_connect.php';

// For debugging - show all errors
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Database connection
$conn = new mysqli('localhost', 'root', '', 'concern');

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Fetch concerns with student information
$join_sql = "SELECT c.id, c.query_text, c.department, c.concern_image, c.submission_date, 
             c.student_id as StudentID, c.student_name as Name 
             FROM concern c 
             ORDER BY c.submission_date DESC";
error_log("Fetching concerns, SQL: $join_sql");

$result = $conn->query($join_sql);
$concerns = [];

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $concerns[] = $row;
    }
    error_log("Found " . count($concerns) . " concerns");
} else {
    error_log("SQL Error or no rows: " . $conn->error);
}

// Return concerns as JSON if the request is made via AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax']) && $_POST['ajax'] === 'true') {
    header('Content-Type: application/json');
    echo json_encode($concerns);
    exit();
}

$conn->close();

function getStatusColor($submissionDate) {
    $submissionTime = strtotime($submissionDate);
    $currentTime = time();
    $diffMinutes = ($currentTime - $submissionTime) / 60;
    
    if ($diffMinutes <= 10) return "green";
    elseif ($diffMinutes <= 20) return "yellow";
    elseif ($diffMinutes <= 30) return "orange";
    else return "red";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/feather-icons/4.29.0/feather.min.js"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700&display=swap');
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Montserrat', sans-serif; }
        body { margin: 0; padding: 0; display: flex; background-color: #f5f6fa; }
        .sidebar { width: 180px; background-color: rgba(0, 61, 115, 1); color: white; height: 100vh; padding-top: 20px; position: fixed; }
        .sidebar .nav-button { padding: 15px; text-align: left; color: white; background: none; border: none; width: 100%; cursor: pointer; display: flex; align-items: center; gap: 10px; font-size: 16px; }
        .sidebar .nav-button:hover { background-color: lightblue; }
        .main-content { margin-left: 180px; padding: 20px; flex-grow: 1; max-width: calc(100vw - 180px); }
        .top-bar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; background: white; padding: 15px; border-radius: 10px; box-shadow: 0 2px 4px rgba(0, 61, 115, 1); }
        .search-box { display: flex; align-items: center; background-color: #f1f1f1; border-radius: 5px; padding: 10px; width: 300px; }
        .search-box input { border: none; outline: none; padding-left: 10px; width: 100%; background: transparent; font-size: 16px; }
        .user-info { display: flex; align-items: center; gap: 10px; font-size: 16px; }
        .user-avatar { width: 40px; height: 40px; color: #ffffff; border-radius: 50%; background-color: rgba(0, 61, 115, 1); display: flex; align-items: center; justify-content: center; cursor: pointer; }
        .concern-item { background-color: white; margin-bottom: 15px; padding: 15px; border-radius: 10px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); transition: all 0.3s ease; position: relative; }
        .concern-header { display: grid; grid-template-columns: 30px minmax(0, 2fr) 200px 40px; align-items: center; gap: 15px; }
        .status-indicator { width: 20px; height: 20px; border-radius: 50%; display: inline-block; }
        .status-green { background-color: #4CAF50; }
        .status-yellow { background-color: #FFC107; }
        .status-orange { background-color: #FF9800; }
        .status-red { background-color: #F44336; }
        .concern-subject { font-size: 18px; margin: 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; font-weight: 500; color: #333; }
        .student-info { font-size: 14px; margin-top: 5px; color: #666; display: flex; align-items: center; gap: 10px; }
        .student-id { background-color: #f0f0f0; padding: 2px 6px; border-radius: 4px; font-weight: 500; }
        .status-badge { height: 45px; background-color: rgba(0, 61, 115, 1); color: white; padding: 8px 15px; border-radius: 5px; text-align: center; font-size: 20px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; display: flex; justify-content: center; align-items: center; }
        .concern-details { margin-top: 15px; max-height: 0; overflow: hidden; transition: all 0.3s ease-in-out; opacity: 0; font-size: 16px; }
        .concern-details.show { max-height: 2000px; opacity: 1; }
        .concern-text { margin: 10px 0; line-height: 1.6; color: #444; font-size: 16px; }
        .concern-footer { margin-top: 15px; display: flex; gap: 10px; }
        .action-button { padding: 8px 15px; background-color: #3498db; color: white; border: none; border-radius: 5px; cursor: pointer; font-size: 15px; transition: background-color 0.2s; font-weight: 500; }
        .action-button:hover { background-color: #2980b9; }
        .delete-button { background-color: #dc3545; }
        .delete-button:hover { background-color: #c82333; }
        .arrow { cursor: pointer; transition: transform 0.3s ease; padding: 8px; width: 40px; height: 40px; display: flex; align-items: center; justify-content: center; border-radius: 50%; background-color: rgba(0, 61, 115, 1); color: white; border: 1px solid #e9ecef; }
        .arrow:hover { background-color: #2c5282; }
        .arrow.rotate { transform: rotate(180deg); }
        .highlight { background-color: rgba(255, 236, 179, 0.4); transition: background-color 0.3s ease; }
        .concerns-list { display: flex; flex-direction: column; }
        .submission-date { color: #666; font-size: 14px; margin: 5px 0; }
        .concern-image { max-width: 300px; border-radius: 8px; margin: 10px 0; }
        .reply-section { display: none; padding: 20px; background-color: #ecf0f1; border-radius: 10px; margin-top: 10px; }
        .reply-textarea { width: 100%; height: 100px; padding: 10px; border-radius: 5px; border: 1px solid #ddd; resize: none; font-size: 16px; font-family: inherit; }
        .confirmation-buttons { margin-top: 10px; display: flex; gap: 10px; justify-content: center; }
        .confirmation-buttons button { padding: 10px 20px; background-color: #3498db; color: white; border: none; border-radius: 5px; cursor: pointer; font-size: 15px; font-weight: 500; }
        .confirmation-buttons button:hover { background-color: #2980b9; }
        .department-filter { display: flex; align-items: center; gap: 10px; margin-bottom: 20px; }
        .department-dropdown { padding: 10px 15px; border-radius: 5px; border: 1px solid #ddd; background-color: white; font-size: 16px; cursor: pointer; min-width: 200px; }
        .logout-modal { position: fixed; top: 0; left: 0; width: 100%; height: 100%; display: flex; justify-content: center; align-items: center; background-color: rgba(0, 0, 0, 0.5); z-index: 1000; }
        .logout-modal-content { background-color: white; padding: 20px; border-radius: 10px; text-align: center; box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1); font-size: 16px; }
        .no-concerns { text-align: center; padding: 20px; background-color: white; border-radius: 10px; margin-top: 20px; font-size: 16px; color: #666; }
        @media (max-width: 768px) { .sidebar { width: 60px; } .main-content { margin-left: 60px; max-width: calc(100vw - 80px); } .concern-header { grid-template-columns: 30px 1fr auto; } .search-box { width: 200px; } .status-badge { font-size: 16px; height: 35px; } .concern-subject { font-size: 16px; } }
        @media (max-width: 480px) { .top-bar { flex-direction: column; gap: 10px; } .search-box { width: 100%; } .concern-header { grid-template-columns: 30px 1fr; } .status-badge { width: 100%; } }
    </style>
</head>
<body>
    <div class="sidebar">
        <nav>
            <button class="nav-button active">
                <i data-feather="bell"></i>
                Inbox
            </button>
            <button class="nav-button" onclick="window.location.href='archive.php'">
                <i data-feather="archive"></i>
                Archive
            </button>
        </nav>
    </div>

    <div class="main-content">
        <div class="top-bar">
            <div class="search-box">
                <i data-feather="search"></i>
                <input type="text" id="student-id-search" placeholder="Search Student ID..." onkeyup="filterByStudentId(this.value)">
            </div>
            <div class="user-info">
                <div class="user-avatar" onclick="toggleLogoutForm()">
                    <i data-feather="user"></i>
                </div>
                <div class="user-details">
                    <a href="#" onclick="toggleLogoutForm()" style="text-decoration: none; color: inherit;">
                        <span class="user-name">logout</span>
                    </a>
                </div>
            </div>
        </div>

        <div class="department-filter">
            <label for="department-dropdown">Filter by Department:</label>
            <select id="department-dropdown" class="department-dropdown" onchange="filterByDepartment(this.value)">
                <option value="all">All Departments</option>
                <option value="Admission">Admission</option>
                <option value="Academic Office">Academic Office</option>
                <option value="Academic Coop">Academic Coop</option>
                <option value="Accounting">Accounting</option>
                <option value="Guidance">Guidance</option>
                <option value="Library">Library</option>
                <option value="LMS">LMS</option>
                <option value="Portal">Portal</option>
                <option value="Registrar">Registrar</option>
            </select>
        </div>

        <div id="inbox" class="concerns-list">
            <?php if (empty($concerns)): ?>
                <div class="no-concerns">
                    <p>No concerns found.</p>
                </div>
            <?php else: ?>
                <?php foreach ($concerns as $concern): ?>
                    <?php $statusColor = getStatusColor($concern['submission_date']); ?>
                    <div class="concern-item" data-department="<?php echo htmlspecialchars($concern['department']); ?>" data-studentid="<?php echo htmlspecialchars($concern['StudentID'] ?? 'N/A'); ?>" data-id="<?php echo $concern['id']; ?>">
                        <div class="concern-header">
                            <div class="status-indicator status-<?php echo $statusColor; ?>" title="Concern Status" data-submission-time="<?php echo htmlspecialchars($concern['submission_date']); ?>"></div>
                            <div>
                                <h3 class="concern-subject"><?php echo htmlspecialchars($concern['query_text']); ?></h3>
                                <div class="student-info">
                                    <span class="student-id">ID: <?php echo htmlspecialchars($concern['StudentID'] ?? 'N/A'); ?></span>
                                    <span><?php echo htmlspecialchars($concern['Name'] ?? 'Unknown Student'); ?></span>
                                </div>
                            </div>
                            <span class="status-badge"><?php echo htmlspecialchars($concern['department']); ?></span>
                            <i class="arrow" onclick="toggleConcernDetails(<?php echo $concern['id']; ?>)" data-feather="chevron-down"></i>
                        </div>
                        <div id="concern-details-<?php echo $concern['id']; ?>" class="concern-details">
                            <div class="submission-date">
                                Submitted on: <?php echo date('F j, Y, g:i a', strtotime($concern['submission_date'])); ?>
                            </div>
                            <?php if (!empty($concern['concern_image'])): ?>
                                <img src="<?php echo htmlspecialchars($concern['concern_image']); ?>" alt="Concern Image" class="concern-image">
                            <?php endif; ?>
                            <p class="concern-text"><?php echo htmlspecialchars($concern['query_text']); ?></p>
                            <div class="concern-footer">
                                <button class="action-button" onclick="openReplySection(<?php echo $concern['id']; ?>)">Reply</button>
                                <button class="action-button" onclick="confirmMarkAsDone(<?php echo $concern['id']; ?>)">Send to Archive</button>
                                <button class="action-button delete-button" onclick="confirmDeleteConcern(<?php echo $concern['id']; ?>)">Delete</button>
                            </div>
                        </div>
                        <div id="reply-section-<?php echo $concern['id']; ?>" class="reply-section">
                            <textarea class="reply-textarea" placeholder="Enter your reply here..."></textarea>
                            <div class="confirmation-buttons">
                                <button onclick="confirmSendReply(<?php echo $concern['id']; ?>)">Send</button>
                                <button onclick="closeReplySection(<?php echo $concern['id']; ?>)">Cancel</button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <div id="logout-modal" class="logout-modal" style="display: none;">
        <div class="logout-modal-content">
            <p>Are you sure you want to logout?</p>
            <div class="confirmation-buttons">
                <button onclick="logout()">Yes</button>
                <button onclick="cancelLogout()">No</button>
            </div>
        </div>
    </div>

    <script>
        // Initialize feather icons when the page loads
        document.addEventListener('DOMContentLoaded', function() {
            feather.replace({ 'stroke-width': 1.5, 'width': 20, 'height': 20 });
        });

        // Fixed Department filter function
        function filterByDepartment(department) {
            console.log('Filtering by department:', department); // Debug log
            
            const inboxElement = document.getElementById('inbox');
            const concerns = document.querySelectorAll('.concern-item');
            let hasMatches = false;
            
            // Clear any existing "no concerns" message
            const existingNoMatch = inboxElement.querySelector('.no-concerns');
            if (existingNoMatch) {
                existingNoMatch.remove();
            }
            
            concerns.forEach(concern => {
                // Get department from data attribute instead of text content
                const concernDepartment = concern.getAttribute('data-department');
                
                console.log('Concern department:', concernDepartment, 'Selected:', department); // Debug log
                
                if (department === 'all' || concernDepartment === department) {
                    concern.style.display = 'block';
                    hasMatches = true;
                } else {
                    concern.style.display = 'none';
                }
            });
            
            // Show no matches message if needed
            if (!hasMatches && department !== 'all') {
                const noMatchDiv = document.createElement('div');
                noMatchDiv.className = 'no-concerns';
                noMatchDiv.innerHTML = `<p>No matching concerns found in ${department} department</p>`;
                inboxElement.appendChild(noMatchDiv);
            }
        }

        // Student ID filter
        function filterByStudentId(studentId) {
            const inboxElement = document.getElementById('inbox');
            const concerns = document.querySelectorAll('.concern-item');
            let hasMatches = false;
            
            // Clear any existing "no concerns" message
            const existingNoMatch = inboxElement.querySelector('.no-concerns');
            if (existingNoMatch) {
                existingNoMatch.remove();
            }
            
            concerns.forEach(concern => {
                const concernStudentId = concern.getAttribute('data-studentid').toLowerCase();
                
                if (studentId === '' || concernStudentId.includes(studentId.toLowerCase())) {
                    concern.style.display = 'block';
                    hasMatches = true;
                } else {
                    concern.style.display = 'none';
                }
            });
            
            // Show no matches message if needed
            if (!hasMatches && studentId !== '') {
                const noMatchDiv = document.createElement('div');
                noMatchDiv.className = 'no-concerns';
                noMatchDiv.innerHTML = `<p>No matching concerns found for student ID: ${studentId}</p>`;
                inboxElement.appendChild(noMatchDiv);
            }
        }

        function openReplySection(concernId) {
            const replySection = document.getElementById(`reply-section-${concernId}`);
            if (replySection) replySection.style.display = 'block';
        }

        function closeReplySection(concernId) {
            const replySection = document.getElementById(`reply-section-${concernId}`);
            if (replySection) replySection.style.display = 'none';
        }

        function confirmSendReply(concernId) {
            const replyTextArea = document.querySelector(`#reply-section-${concernId} .reply-textarea`);
            if (!replyTextArea) return;

            const replyText = replyTextArea.value.trim();
            if (replyText === '') {
                alert("Please enter a reply.");
                return;
            }

            if (confirm("Do you want to send this reply?")) {
                const formData = new FormData();
                formData.append('concern_id', concernId);
                formData.append('reply_text', replyText);
                
                fetch('save_reply.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert("Reply sent successfully.");
                        closeReplySection(concernId);
                        replyTextArea.value = '';
                    } else {
                        alert("Error sending reply: " + (data.error || "Unknown error"));
                    }
                })
                .catch(error => {
                    console.error("Error:", error);
                    alert("Failed to send reply.");
                });
            }
        }

        function toggleConcernDetails(id) {
            const detailsElement = document.getElementById(`concern-details-${id}`);
            if (!detailsElement) return;

            const arrowElement = detailsElement.parentElement.querySelector('.arrow');
            detailsElement.classList.toggle('show');
            if (arrowElement) arrowElement.classList.toggle('rotate');
        }

        function confirmMarkAsDone(concernId) {
            if (!confirm("Are you sure you want to send this concern to archive?")) return;

            const concernElement = document.querySelector(`.concern-item[data-id="${concernId}"]`);
            const originalHTML = concernElement ? concernElement.outerHTML : null;
            
            const buttons = concernElement.querySelectorAll('button');
            buttons.forEach(btn => btn.disabled = true);

            fetch('archive_concern.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=mark_done&concern_id=${concernId}`
            })
            .then(response => {
                if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    if (concernElement) {
                        concernElement.style.transition = 'all 0.5s ease';
                        concernElement.style.opacity = '0';
                        concernElement.style.height = '0';
                        concernElement.style.margin = '0';
                        concernElement.style.padding = '0';
                        concernElement.style.overflow = 'hidden';
                        
                        setTimeout(() => {
                            concernElement.remove();
                            checkEmptyState();
                        }, 500);
                    }
                    showAlert("Concern archived successfully!", "success");
                } else {
                    throw new Error(data.error || "Unknown server error");
                }
            })
            .catch(error => {
                console.error("Error:", error);
                showAlert("Operation failed: " + error.message, "error");
                if (buttons) buttons.forEach(btn => btn.disabled = false);
            });
        }

        function checkEmptyState() {
            const visibleConcerns = document.querySelectorAll('.concern-item[style*="display: block"], .concern-item:not([style*="display: none"])');
            if (visibleConcerns.length === 0) {
                document.getElementById('inbox').innerHTML = `
                    <div class="no-concerns">
                        <p>No concerns found.</p>
                    </div>
                `;
            }
        }

        function confirmDeleteConcern(concernId) {
            if (confirm("Are you sure you want to permanently delete this concern?")) {
                const concernElement = document.querySelector(`.concern-item[data-id="${concernId}"]`);
                if (concernElement) {
                    concernElement.style.transition = 'opacity 0.3s ease';
                    concernElement.style.opacity = '0';
                    setTimeout(() => {
                        concernElement.remove();
                        checkEmptyState();
                    }, 300);
                }

                const formData = new FormData();
                formData.append('concern_id', concernId);
                formData.append('action', 'delete');
                
                fetch('archive_concern.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => {
                    if (!response.ok) throw new Error('Server returned ' + response.status + ' ' + response.statusText);
                    return response.json();
                })
                .then(data => {
                    if (!data.success) {
                        showAlert("Error: " + (data.error || "Failed to delete concern"), "error");
                        if (concernElement) {
                            concernElement.style.opacity = '1';
                            document.getElementById('inbox').prepend(concernElement);
                        }
                    } else {
                        showAlert("Concern deleted permanently!", "success");
                    }
                })
                .catch(error => {
                    console.error("Error:", error);
                    showAlert("Failed to delete concern: " + error.message, "error");
                    if (concernElement) {
                        concernElement.style.opacity = '1';
                        document.getElementById('inbox').prepend(concernElement);
                    }
                });
            }
        }

        function showAlert(message, type) {
            const alertDiv = document.createElement('div');
            alertDiv.className = `alert alert-${type}`;
            alertDiv.textContent = message;
            alertDiv.style.position = 'fixed';
            alertDiv.style.top = '20px';
            alertDiv.style.right = '20px';
            alertDiv.style.padding = '10px 20px';
            alertDiv.style.borderRadius = '5px';
            alertDiv.style.color = 'white';
            alertDiv.style.backgroundColor = type === 'success' ? '#4CAF50' : '#F44336';
            alertDiv.style.zIndex = '1000';
            alertDiv.style.boxShadow = '0 2px 10px rgba(0,0,0,0.2)';
            alertDiv.style.transition = 'opacity 0.3s ease';
            
            document.body.appendChild(alertDiv);
            setTimeout(() => {
                alertDiv.style.opacity = '0';
                setTimeout(() => alertDiv.remove(), 300);
            }, 3000);
        }

        function fetchConcerns() {
            const formData = new FormData();
            formData.append('ajax', 'true');
            
            fetch('admin.php', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (!response.ok) throw new Error('Network response was not ok ' + response.statusText);
                return response.json();
            })
            .then(data => {
                const inboxElement = document.getElementById('inbox');
                inboxElement.innerHTML = data.length ? data.map(concern => `
                    <div class="concern-item" data-department="${concern.department}" data-studentid="${concern.StudentID || 'N/A'}" data-id="${concern.id}">
                        <div class="concern-header">
                            <div class="status-indicator status-${getStatusColor(concern.submission_date)}" title="Concern Status" data-submission-time="${concern.submission_date}"></div>
                            <div>
                                <h3 class="concern-subject">${concern.query_text}</h3>
                                <div class="student-info">
                                    <span class="student-id">ID: ${concern.StudentID || 'N/A'}</span>
                                    <span>${concern.Name || 'Unknown Student'}</span>
                                </div>
                            </div>
                            <span class="status-badge">${concern.department}</span>
                            <i class="arrow" onclick="toggleConcernDetails(${concern.id})" data-feather="chevron-down"></i>
                        </div>
                        <div id="concern-details-${concern.id}" class="concern-details">
                            <div class="submission-date">Submitted on: ${new Date(concern.submission_date).toLocaleString()}</div>
                            ${concern.concern_image ? `<img src="${concern.concern_image}" alt="Concern Image" class="concern-image">` : ''}
                            <p class="concern-text">${concern.query_text}</p>
                            <div class="concern-footer">
                                <button class="action-button" onclick="openReplySection(${concern.id})">Reply</button>
                                <button class="action-button" onclick="confirmMarkAsDone(${concern.id})">Mark as Done</button>
                                <button class="action-button delete-button" onclick="confirmDeleteConcern(${concern.id})">Delete</button>
                            </div>
                        </div>
                        <div id="reply-section-${concern.id}" class="reply-section">
                            <textarea class="reply-textarea" placeholder="Enter your reply here..."></textarea>
                            <div class="confirmation-buttons">
                                <button onclick="confirmSendReply(${concern.id})">Send</button>
                                <button onclick="closeReplySection(${concern.id})">Cancel</button>
                            </div>
                        </div>
                    </div>
                `).join('') : '<div class="no-concerns"><p>No concerns found.</p></div>';
                feather.replace();
            })
            .catch(error => {
                console.error("Error fetching concerns:", error);
                showAlert("Failed to refresh concern list: " + error.message, "error");
            });
        }

        function getStatusColor(submissionDate) {
            const diffMinutes = (new Date() - new Date(submissionDate)) / 60000;
            return diffMinutes <= 10 ? 'green' : diffMinutes <= 20 ? 'yellow' : diffMinutes <= 30 ? 'orange' : 'red';
        }

        function toggleLogoutForm() {
            const logoutModal = document.getElementById('logout-modal');
            if (logoutModal) logoutModal.style.display = 'flex';
        }

        function cancelLogout() {
            const logoutModal = document.getElementById('logout-modal');
            if (logoutModal) logoutModal.style.display = 'none';
        }

        function logout() {
            window.location.href = 'index.php';
        }
    </script>
</body>
</html>