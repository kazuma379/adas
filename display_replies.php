<?php
// Include database connection
require 'student_connect.php';

// Database connection
$host = 'localhost';
$username = 'root';
$password = '';
$database = 'concern';

$conn = new mysqli($host, $username, $password, $database);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Function to fetch replies with department information
function fetchReplies() {
    global $conn;
    
    // Query to get replies with department information
    $sql = "SELECT r.id, r.concern_id, r.reply_text, r.department, r.reply_date 
            FROM replies r 
            ORDER BY r.reply_date DESC";
    
    $result = $conn->query($sql);
    $replies = [];
    
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $replies[] = $row;
        }
    }
    
    return $replies;
}

// Get all replies
$replies = fetchReplies();

// Return as JSON if AJAX request
if (isset($_GET['format']) && $_GET['format'] === 'json') {
    header('Content-Type: application/json');
    echo json_encode($replies);
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Replies by Department</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <style>
        body {
            font-family: 'Montserrat', sans-serif;
            background-color: #f5f6fa;
            margin: 0;
            padding: 20px;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        
        h1 {
            color: rgba(0, 61, 115, 1);
            text-align: center;
            margin-bottom: 30px;
        }
        
        .replies-list {
            display: grid;
            gap: 15px;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
        }
        
        .reply-card {
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            padding: 15px;
            transition: transform 0.2s;
        }
        
        .reply-card:hover {
            transform: translateY(-5px);
        }
        
        .department-badge {
            background-color: rgba(0, 61, 115, 1);
            color: white;
            padding: 5px 10px;
            border-radius: 5px;
            display: inline-block;
            margin-bottom: 10px;
            font-weight: 500;
        }
        
        .reply-text {
            font-size: 16px;
            line-height: 1.5;
            margin-bottom: 10px;
        }
        
        .reply-date {
            color: #666;
            font-size: 14px;
            text-align: right;
        }
        
        .filters {
            display: flex;
            justify-content: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 10px;
        }
        
        .filter-btn {
            background-color: white;
            border: 1px solid rgba(0, 61, 115, 1);
            color: rgba(0, 61, 115, 1);
            padding: 8px 15px;
            border-radius: 20px;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .filter-btn:hover, .filter-btn.active {
            background-color: rgba(0, 61, 115, 1);
            color: white;
        }
        
        .no-results {
            text-align: center;
            padding: 30px;
            font-size: 18px;
            color: #666;
            grid-column: 1 / -1;
        }
        
        @media (max-width: 768px) {
            .replies-list {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Replies by Department</h1>
        
        <div class="filters">
            <button class="filter-btn active" data-department="all">All Departments</button>
            <?php
            // Get unique departments
            $departments = [];
            foreach ($replies as $reply) {
                if (!in_array($reply['department'], $departments)) {
                    $departments[] = $reply['department'];
                    echo '<button class="filter-btn" data-department="' . htmlspecialchars($reply['department']) . '">' . htmlspecialchars($reply['department']) . '</button>';
                }
            }
            ?>
        </div>
        
        <div class="replies-list" id="replies-container">
            <?php if (count($replies) > 0): ?>
                <?php foreach ($replies as $reply): ?>
                    <div class="reply-card" data-department="<?php echo htmlspecialchars($reply['department']); ?>">
                        <div class="department-badge"><?php echo htmlspecialchars($reply['department']); ?></div>
                        <p class="reply-text"><?php echo htmlspecialchars($reply['reply_text']); ?></p>
                        <p class="reply-date">Replied on: <?php echo date('F j, Y, g:i a', strtotime($reply['reply_date'])); ?></p>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-results">No replies found</div>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        // Filter replies by department
        document.querySelectorAll('.filter-btn').forEach(button => {
            button.addEventListener('click', function() {
                // Update active button
                document.querySelectorAll('.filter-btn').forEach(btn => btn.classList.remove('active'));
                this.classList.add('active');
                
                const selectedDepartment = this.getAttribute('data-department');
                const replyCards = document.querySelectorAll('.reply-card');
                
                // Show/hide cards based on department
                replyCards.forEach(card => {
                    if (selectedDepartment === 'all' || card.getAttribute('data-department') === selectedDepartment) {
                        card.style.display = 'block';
                    } else {
                        card.style.display = 'none';
                    }
                });
                
                // Check if any cards are visible
                const visibleCards = document.querySelectorAll('.reply-card[style="display: block;"]');
                const container = document.getElementById('replies-container');
                
                // Show "no results" message if no cards are visible
                if (visibleCards.length === 0) {
                    const noResults = document.createElement('div');
                    noResults.className = 'no-results';
                    noResults.textContent = 'No replies found for this department';
                    container.appendChild(noResults);
                } else {
                    const existingNoResults = container.querySelector('.no-results');
                    if (existingNoResults) {
                        existingNoResults.remove();
                    }
                }
            });
        });
    </script>
</body>
</html>
<?php $conn->close(); ?>