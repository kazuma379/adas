<?php
// Include your database connection
require 'student_connect.php';

$conn = new mysqli('localhost', 'root', '', 'concern');

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Fetch archived concerns
$sql = "SELECT * FROM archive ORDER BY resolved_date DESC";
$result = $conn->query($sql);
$archived_concerns = [];

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $archived_concerns[] = $row;
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Archive</title>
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
        .archive-item { background-color: white; margin-bottom: 15px; padding: 15px; border-radius: 10px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); transition: all 0.3s ease; position: relative; }
        .archive-header { display: grid; grid-template-columns: 30px minmax(0, 2fr) 200px 40px; align-items: center; gap: 15px; }
        .concern-subject { font-size: 18px; margin: 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; font-weight: 500; color: #333; }
        .student-info { font-size: 14px; margin-top: 5px; color: #666; display: flex; align-items: center; gap: 10px; }
        .student-id { background-color: #f0f0f0; padding: 2px 6px; border-radius: 4px; font-weight: 500; }
        .status-badge { height: 45px; background-color: #4CAF50; color: white; padding: 8px 15px; border-radius: 5px; text-align: center; font-size: 20px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; display: flex; justify-content: center; align-items: center; }
        .concern-details { margin-top: 15px; max-height: 0; overflow: hidden; transition: all 0.3s ease-in-out; opacity: 0; font-size: 16px; }
        .concern-details.show { max-height: 2000px; opacity: 1; }
        .concern-text { margin: 10px 0; line-height: 1.6; color: #444; font-size: 16px; }
        .arrow { cursor: pointer; transition: transform 0.3s ease; padding: 8px; width: 40px; height: 40px; display: flex; align-items: center; justify-content: center; border-radius: 50%; background-color: rgba(0, 61, 115, 1); color: white; border: 1px solid #e9ecef; }
        .arrow:hover { background-color: #2c5282; }
        .arrow.rotate { transform: rotate(180deg); }
        .archives-list { display: flex; flex-direction: column; }
        .submission-date, .resolved-date { color: #666; font-size: 14px; margin: 5px 0; }
        .concern-image { max-width: 300px; border-radius: 8px; margin: 10px 0; }
        .department-filter { display: flex; align-items: center; gap: 10px; margin-bottom: 20px; }
        .department-dropdown { padding: 10px 15px; border-radius: 5px; border: 1px solid #ddd; background-color: white; font-size: 16px; cursor: pointer; min-width: 200px; }
        .logout-modal { position: fixed; top: 0; left: 0; width: 100%; height: 100%; display: flex; justify-content: center; align-items: center; background-color: rgba(0, 0, 0, 0.5); z-index: 1000; }
        .logout-modal-content { background-color: white; padding: 20px; border-radius: 10px; text-align: center; box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1); font-size: 16px; }
        .no-archives { text-align: center; padding: 20px; background-color: white; border-radius: 10px; margin-top: 20px; font-size: 16px; color: #666; }
        .action-buttons { display: flex; gap: 10px; margin-top: 15px; }
        .restore-button { padding: 8px 15px; background-color: #28a745; color: white; border: none; border-radius: 5px; cursor: pointer; font-size: 15px; transition: background-color 0.2s; font-weight: 500; }
        .restore-button:hover { background-color: #218838; }
        .delete-button { padding: 8px 15px; background-color: #dc3545; color: white; border: none; border-radius: 5px; cursor: pointer; font-size: 15px; transition: background-color 0.2s; font-weight: 500; }
        .delete-button:hover { background-color: #c82333; }
        @media (max-width: 768px) { .sidebar { width: 60px; } .main-content { margin-left: 60px; max-width: calc(100vw - 80px); } .archive-header { grid-template-columns: 30px 1fr auto; } .search-box { width: 200px; } .status-badge { font-size: 16px; height: 35px; } .concern-subject { font-size: 16px; } }
        @media (max-width: 480px) { .top-bar { flex-direction: column; gap: 10px; } .search-box { width: 100%; } .archive-header { grid-template-columns: 30px 1fr; } .status-badge { width: 100%; } }
    </style>
</head>
<body>
    <div class="sidebar">
        <nav>
            <button class="nav-button" onclick="window.location.href='admin.php'">
                <i data-feather="bell"></i>
                Inbox
            </button>
            <button class="nav-button active">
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

        <h1 style="margin-bottom: 20px; color: #333">Archived Concerns</h1>

        <div id="archives" class="archives-list">
            <?php if (empty($archived_concerns)): ?>
                <div class="no-archives">
                    <p>No archived concerns found. Concerns will appear here once they are marked as done.</p>
                </div>
            <?php else: ?>
                <?php foreach ($archived_concerns as $concern): ?>
                    <div class="archive-item" data-department="<?php echo htmlspecialchars($concern['department']); ?>" data-studentid="<?php echo htmlspecialchars($concern['student_id'] ?? 'N/A'); ?>" data-id="<?php echo $concern['concern_id']; ?>">
                        <div class="archive-header">
                            <div style="width: 20px; height: 20px; border-radius: 50%; background-color: #4CAF50;"></div>
                            <div>
                                <h3 class="concern-subject"><?php echo htmlspecialchars($concern['query_text']); ?></h3>
                                <div class="student-info">
                                    <span class="student-id">ID: <?php echo htmlspecialchars($concern['student_id'] ?? 'N/A'); ?></span>
                                    <span><?php echo htmlspecialchars($concern['student_name'] ?? 'Unknown Student'); ?></span>
                                </div>
                            </div>
                            <span class="status-badge">Done</span>
                            <i class="arrow" onclick="toggleConcernDetails(<?php echo $concern['concern_id']; ?>)" data-feather="chevron-down"></i>
                        </div>
                        <div id="concern-details-<?php echo $concern['concern_id']; ?>" class="concern-details">
                            <div class="submission-date">
                                Submitted on: <?php echo date('F j, Y, g:i a', strtotime($concern['submission_date'])); ?>
                            </div>
                            <div class="resolved-date">
                                Resolved on: <?php echo date('F j, Y, g:i a', strtotime($concern['resolved_date'])); ?>
                            </div>
                            <?php if (!empty($concern['concern_image'])): ?>
                                <img src="<?php echo htmlspecialchars($concern['concern_image']); ?>" alt="Concern Image" class="concern-image">
                            <?php endif; ?>
                            <p class="concern-text"><?php echo htmlspecialchars($concern['query_text']); ?></p>
                            <div class="action-buttons">
                                <button class="restore-button" onclick="confirmRestoreConcern(<?php echo $concern['concern_id']; ?>)">Restore Concern</button>
                                <button class="delete-button" onclick="confirmDeleteFromArchive(<?php echo $concern['concern_id']; ?>)">Delete Permanently</button>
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
        document.addEventListener('DOMContentLoaded', function() {
            feather.replace({ 'stroke-width': 1.5, 'width': 20, 'height': 20 });
        });
        
        function toggleConcernDetails(id) {
            const detailsElement = document.getElementById(`concern-details-${id}`);
            if (!detailsElement) return;

            const arrowElement = detailsElement.parentElement.querySelector('.arrow');
            detailsElement.classList.toggle('show');
            if (arrowElement) arrowElement.classList.toggle('rotate');
        }

        function filterByDepartment(department) {
            const concerns = document.querySelectorAll('.archive-item');
            concerns.forEach(concern => {
                const concernDept = concern.dataset.department;
                if (!department || department === 'all' || concernDept === department) {
                    concern.style.display = 'block';
                } else {
                    concern.style.display = 'none';
                }
            });
        }

        function filterByStudentId(query) {
            const concerns = document.querySelectorAll('.archive-item');
            const searchQuery = query.toLowerCase().trim();
            concerns.forEach(concern => {
                const studentId = (concern.dataset.studentid || '').toLowerCase();
                if (!searchQuery || studentId.includes(searchQuery)) {
                    concern.style.display = 'block';
                } else {
                    concern.style.display = 'none';
                }
            });
        }

        function confirmRestoreConcern(concernId) {
            if (confirm("Restore this concern back to the inbox?")) {
                const formData = new FormData();
                formData.append('concern_id', concernId);
                formData.append('action', 'restore');
                
                fetch('archive_concern.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => {
                    if (!response.ok) throw new Error('Server returned ' + response.status + ' ' + response.statusText);
                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        const concernElement = document.querySelector(`.archive-item[data-id="${concernId}"]`);
                        if (concernElement) concernElement.remove();
                        showAlert("Concern restored successfully!", "success");
                        // Refresh admin.php to show the restored concern
                        fetch('admin.php', {
                            method: 'POST',
                            body: new FormData().append('ajax', 'true')
                        }).then(() => window.location.href = 'admin.php');
                    } else {
                        showAlert("Error: " + (data.error || "Failed to restore concern"), "error");
                    }
                })
                .catch(error => {
                    console.error("Error:", error);
                    showAlert("Failed to restore concern: " + error.message, "error");
                });
            }
        }

     function confirmDeleteFromArchive(concernId) {
    if (confirm("Are you sure you want to permanently delete this concern?\nThis cannot be undone!")) {
        const concernElement = document.querySelector(`.archive-item[data-id="${concernId}"]`);
        
        // Immediate visual feedback
        if (concernElement) {
            concernElement.style.transition = 'all 0.5s';
            concernElement.style.opacity = '0';
            concernElement.style.height = '0';
            concernElement.style.padding = '0';
            concernElement.style.margin = '0';
            concernElement.style.overflow = 'hidden';
        }

        fetch('archive_concern.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `action=delete_from_archive&concern_id=${concernId}`
        })
        .then(response => {
            if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);
            return response.json();
        })
        .then(data => {
            if (!data.success) {
                // Restore element if failed
                if (concernElement) {
                    concernElement.style.opacity = '1';
                    concernElement.style.height = '';
                    concernElement.style.padding = '';
                    concernElement.style.margin = '';
                }
                throw new Error(data.error || "Deletion failed");
            }
            // Remove element completely after animation
            setTimeout(() => {
                if (concernElement) concernElement.remove();
                checkArchiveEmptyState();
            }, 500);
        })
        .catch(error => {
            console.error("Error:", error);
            alert(`Deletion failed: ${error.message}`);
        });
    }
}

function checkArchiveEmptyState() {
    if (document.querySelectorAll('.archive-item').length === 0) {
        document.getElementById('archives').innerHTML = `
            <div class="no-archives">
                <p>No archived concerns found.</p>
            </div>
        `;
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