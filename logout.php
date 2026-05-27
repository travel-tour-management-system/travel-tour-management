<?php
// logout.php
session_start();
// Clear all session variables
$_SESSION = array();

// Destroy the session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Destroy the session
session_destroy();

// Handle immediate redirect if login button is pressed
if (isset($_POST['login'])) {
    header('Location: index.php');
    exit;
}
$error = '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta http-equiv="refresh" content="4;url=index.php"> <!-- Redirect to login after 4 seconds -->
<title>Logout Successful</title>
<link rel="stylesheet" href="../css/style.css">
<style>
  /* Background */
  body {
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      background: linear-gradient(135deg, #0202e4ff, #ffffffff);
      height: 100vh;
      margin: 0;
      display: flex;
      flex-direction: column;
      color: #333;
  }

  /* Main content area */
  main {
      flex: 1;
      display: flex;
      justify-content: center;
      align-items: center;
      padding: 20px;
  }

  /* Card */
  .card {
      background: #ffffff;
      padding: 40px 30px;
      border-radius: 12px;
      box-shadow: 0 10px 25px rgba(0,0,0,0.2);
      width: 100%;
      max-width: 400px;
      text-align: center;
      transition: transform 0.3s, box-shadow 0.3s;
  }

  .card:hover {
      transform: translateY(-5px);
      box-shadow: 0 15px 35px rgba(0,0,0,0.3);
  }

  .card h2 {
      margin-bottom: 20px;
      color: #0202e4ff;
      font-size: 28px;
      font-weight: 600;
  }

  .card p {
      margin-bottom: 25px;
      color: #555;
      font-size: 16px;
      line-height: 1.5;
  }

  /* Button */
  .btn {
      width: 100%;
      padding: 12px;
      background: #2575fc;
      color: #fff;
      border: none;
      border-radius: 8px;
      font-size: 16px;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.3s ease;
      outline: 2px solid transparent;
      outline-offset: 2px;
  }

  .btn:hover {
      background: #1a5ddb;
      transform: translateY(-3px);
      box-shadow: 0 8px 20px rgba(37, 117, 252, 0.4);
      outline: 2px solid #ffffff;
  }

  .btn:active {
      transform: translateY(-1px);
  }

  /* Countdown message */
  .countdown {
      margin-top: 15px;
      font-size: 14px;
      color: #777;
      font-style: italic;
  }

  /* Success message */
  .alert-success {
      background: #ddffdd;
      color: #2d8515;
      padding: 12px;
      margin-bottom: 20px;
      border-radius: 6px;
      text-align: center;
      border-left: 4px solid #2d8515;
  }

  /* Error message */
  .alert-error {
      background: #ffdddd;
      color: #d8000c;
      padding: 12px;
      margin-bottom: 20px;
      border-radius: 6px;
      text-align: center;
      border-left: 4px solid #d8000c;
  }

  /* Responsive */
  @media (max-width: 480px) {
      .card {
          padding: 30px 20px;
      }
      .card h2 {
          font-size: 24px;
      }
  }
</style>
</head>
<body>
 <main>  
  <div class="card">
   <h2>Logout Successful</h2>
   <div class="alert-success">
       You have been successfully logged out.
   </div>
   <p>Thank you for using our system. You will be automatically redirected to the login page.</p>
   
   <?php if ($error): ?>
       <div class="alert-error"><?= htmlspecialchars($error) ?></div>
   <?php endif; ?>
   
   <form method="post">
     <button type="submit" class="btn" name="login">Return to Login Now</button>
   </form>
   
   <div class="countdown">
       Redirecting in 4 seconds...
   </div>
  </div>
 </main>
 
 <script>
 // Dynamic countdown timer
 let seconds = 4;
 const countdownElement = document.querySelector('.countdown');
 const countdownInterval = setInterval(() => {
     seconds--;
     if (seconds > 0) {
         countdownElement.textContent = `Redirecting in ${seconds} second${seconds !== 1 ? 's' : ''}...`;
     } else {
         countdownElement.textContent = 'Redirecting now...';
         clearInterval(countdownInterval);
     }
 }, 1000);
 </script>
</body>
</html>