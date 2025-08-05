function sendQuery() {
    var queryText = document.getElementById("query-text").value.trim();
    var selectedConcern = document.getElementById("concerns").value;

    if (queryText === '') {
        alert("Please enter a query before sending.");
    } else {
        var confirmation = confirm("Are you sure you want to send this query?");
        if (confirmation) {
            // Prepare data to send via POST
            var formData = new FormData();
            formData.append("query_text", queryText);
            formData.append("concern_type", selectedConcern);

            // Send query data to PHP script via AJAX
            fetch('insert_query.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.text())
            .then(data => {
                alert(data);  // Show the success/error message from PHP
                closeModal(); // Close the modal after submission
            })
            .catch(error => {
                console.error('Error:', error);
            });
        }
    }
}

function showInbox() {
    document.getElementById('announcement-section').style.display = 'none';
    document.getElementById('inbox-section').style.display = 'block';
    document.getElementById('queries-section').style.display = 'none';
    document.getElementById('faqs-section').style.display = 'none';
    document.getElementById('user-info-section').style.display = 'none';
    
    // Hide the "plus-button" when in Inbox
    document.querySelector('.plus-button').style.display = 'none';
}

function showQueries() {
    document.getElementById('announcement-section').style.display = 'none';
    document.getElementById('inbox-section').style.display = 'none';
    document.getElementById('queries-section').style.display = 'block';
    document.getElementById('faqs-section').style.display = 'none';
    document.getElementById('user-info-section').style.display = 'none';
    
    // Show the "plus-button" only on the Queries section
    document.querySelector('.plus-button').style.display = 'flex';
}

function goToAnnouncements() {
    document.getElementById('announcement-section').style.display = 'block';
    document.getElementById('inbox-section').style.display = 'none';
    document.getElementById('queries-section').style.display = 'none';
    document.getElementById('faqs-section').style.display = 'none';
    document.getElementById('user-info-section').style.display = 'none';
    
    // Hide the "plus-button" when not on Queries
    document.querySelector('.plus-button').style.display = 'none';
}

function showAnnouncements() {
    document.getElementById('announcement-section').style.display = 'block';
    document.getElementById('inbox-section').style.display = 'none';
    document.getElementById('queries-section').style.display = 'none';
    document.getElementById('faqs-section').style.display = 'none';
    document.getElementById('user-info-section').style.display = 'none';
    
    // Hide the "plus-button" when not on Queries
    document.querySelector('.plus-button').style.display = 'none';
}

function showFAQ() {
    document.getElementById('announcement-section').style.display = 'none';
    document.getElementById('inbox-section').style.display = 'none';
    document.getElementById('queries-section').style.display = 'none';
    document.getElementById('faqs-section').style.display = 'block';
    document.getElementById('user-info-section').style.display = 'none';

    // Hide the "plus-button" when not on Queries
    document.querySelector('.plus-button').style.display = 'none';
}

function showUserInfo() {
    document.getElementById('announcement-section').style.display = 'none';
    document.getElementById('inbox-section').style.display = 'none';
    document.getElementById('queries-section').style.display = 'none';
    document.getElementById('faqs-section').style.display = 'none';
    document.getElementById('user-info-section').style.display = 'block';

    // Hide the "plus-button" when not on Queries
    document.querySelector('.plus-button').style.display = 'none';
}

function openQueryForm() {
    document.getElementById("query-modal").style.display = "flex";
}

function closeModal() {
    document.getElementById("query-modal").style.display = "none";
    document.getElementById("query-text").value = ''; 
    document.getElementById("file-upload").value = ''; // Clear the file input
}

function toggleSlideMenu() {
    const menu = document.getElementById("sliding-menu");
    menu.style.right = "0px";
}

function closeSlideMenu() {
    const menu = document.getElementById("sliding-menu");
    menu.style.right = "-300px";
}

function signOut() {
    var confirmation = confirm("Are you sure you want to sign out?");
    if (confirmation) {
        alert("Signed out successfully.");
        window.location.href = "index.php";  // Redirects to index.php
    }
}
// Add these new functions to the existing student.js
function showEditProfile() {
    document.getElementById("edit-profile-modal").style.display = "flex";
}

function closeEditModal() {
    document.getElementById("edit-profile-modal").style.display = "none";
}

// Update the existing signOut function
function signOut() {
    var confirmation = confirm("Are you sure you want to sign out?");
    if (confirmation) {
        window.location.href = "logout.php";
    }
}

function loadInboxMessages() {
    const inboxContainer = document.getElementById('inbox-messages');
    inboxContainer.innerHTML = '<div class="loading">Loading messages...</div>';
    
    fetch('fetch_adminreply.php')
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(data => {
            if (!data.success) {
                inboxContainer.innerHTML = `<div class="error-message">${data.error || 'Error loading messages'}</div>`;
                return;
            }
            
            if (data.replies.info) {
                inboxContainer.innerHTML = `<div class="no-messages">${data.replies.info}</div>`;
                return;
            }
            
            let html = '';
            data.replies.forEach(reply => {
                html += `
                    <div class="inbox-message">
                        <div class="message-header">
                            <span class="concern-id">Concern #${reply.concern_id}</span>
                            <span class="department">${reply.department || 'General'}</span>
                            <span class="date">${formatDate(reply.reply_date)}</span>
                        </div>
                        <div class="original-concern">
                            <strong>Your concern:</strong>
                            <p>${reply.original_concern || 'No concern text available'}</p>
                        </div>
                        <div class="message-content">
                            <strong>Admin response:</strong>
                            <p>${reply.reply_text || 'No reply text available'}</p>
                        </div>
                        <button class="reply-button" onclick="replyToMessage(${reply.concern_id}, '${reply.department || 'General'}')">
                            Reply
                        </button>
                    </div>
                `;
            });
            
            inboxContainer.innerHTML = html || '<div class="no-messages">No messages in your inbox.</div>';
        })
        .catch(error => {
            inboxContainer.innerHTML = `
                <div class="error-message">
                    Failed to load messages. Please try again.<br>
                    ${error.message}
                </div>
            `;
            console.error('Error fetching inbox messages:', error);
        });
}

function formatDate(dateString) {
    if (!dateString) return 'No date';
    const options = { 
        year: 'numeric', 
        month: 'short', 
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    };
    return new Date(dateString).toLocaleString(undefined, options);
}

function replyToMessage(concernId, department) {
    // Show the queries section
    showQueries();
    
    // Open the query form
    openQueryForm();
    
    // Pre-fill the department
    document.getElementById("concerns").value = department;
    
    // Add a reference to the concern ID in the query text
    document.getElementById("query-text").placeholder = `Replying to Concern #${concernId}...`;
    
    // Focus on the query text area
    document.getElementById("query-text").focus();
}