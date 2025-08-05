<?php
// Include the database connection file
require 'db_connect.php';
session_start();

// Display messages for login/signup (e.g., after registration or login failure)
if (isset($_SESSION['success_message'])) {
    echo '<div class="notice success">' . $_SESSION['success_message'] . '</div>';
    unset($_SESSION['success_message']);
}

if (isset($_SESSION['login_error'])) {
    echo '<div class="notice error">' . $_SESSION['login_error'] . '</div>';
    unset($_SESSION['login_error']);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css">
    <title>ICCT Colleges</title>
</head>
<body>
    <div class="header">
        <h1>ICCT COLLEGES</h1>
    </div>
    <div class="headerta">
        
    </div>
    <div class="logo-container">
        <img src="logo.jpg" alt="Logo">
    </div>

    <!-- Social Media Links -->
    <div class="social-media">
        <div class="logo-item">
            <a href="https://www.facebook.com/IM4ICCT" class="icon">
                <i class="fa-brands fa-facebook-f"></i><span class="logo-caption">Main</span>
            </a>
        </div>
        <div class="logo-item">
            <a href="https://www.facebook.com/profile.php?id=100064153265505" class="icon">
                <i class="fa-brands fa-facebook-f"></i><span class="logo-caption">Antipolo</span>
            </a>
        </div>
    </div>

    <!-- Login/Signup Form -->
    <div class="container" id="container">
        <div class="form-container sign-up">
            <form action="signup.php" method="POST" class="form">
               <h1>Create Account</h1>
                <input type="text" name="name" placeholder="Name" required>
            <!--    <input type="email" name="email" placeholder="Email" required> -->
                <input type="text" name="student_id" placeholder="Student ID" required>
                <input type="password" name="password" placeholder="Create Password" required>
                <input type="password" name="confirm_password" placeholder="Confirm Password" required>
                <button type="submit">Sign Up</button>
            </form>
        </div>

        <div class="form-container sign-in">
            <form action="signin.php" method="POST">
                <h1>Sign In</h1>
                <input type="text" name="student_id" placeholder="Student ID" required>
                <input type="password" name="password" placeholder="Password" required>
                <button type="submit">Sign In</button>
            </form>
            <div id="login-error-message" class="error-message">
                <?php
                    if (isset($_SESSION['login_error'])) {
                        echo $_SESSION['login_error'];
                        unset($_SESSION['login_error']);
                    }
                ?>
            </div>
        </div>

        <div class="toggle-container">
            <div class="toggle">
                <div class="toggle-panel toggle-left">
                    <h1>Welcome!</h1>
                    <p>Already have an account? Sign In Here:</p>
                    <button class="hidden" id="login">Sign In</button>
                </div>
                <div class="toggle-panel toggle-right">
                    <h1>Hello Student!</h1>
                    <p>Don't have an account? Sign Up Here:</p>
                    <button class="hidden" id="register">Sign Up</button>
                </div>
            </div>
        </div>
    </div>

    <script src="script.js" type="module"></script>
    <script>
        // Toggle between sign-up and sign-in forms
        const container = document.getElementById('container');
        const registerBtn = document.getElementById('register');
        const loginBtn = document.getElementById('login');

        registerBtn.addEventListener('click', () => {
            container.classList.add("active");
        });

        loginBtn.addEventListener('click', () => {
            container.classList.remove("active");
        });
    </script>
</body>
</html>
