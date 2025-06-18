<?php
require_once 'functions.php';

session_start();

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['email'])) {
        $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            if (isEmailRegistered($email)) {
                $message = "Email is already registered.";
            } else {
                $verificationCode = generateVerificationCode();
                $_SESSION['verification_email'] = $email;
                $_SESSION['verification_code'] = $verificationCode;

                if (sendVerificationEmail($email, $verificationCode)) {
                    $message = "Verification code sent to " . htmlspecialchars($email) . ". Please enter the code below.";
                } else {
                    $message = "Failed to send verification email.";
                }
            }
        } else {
            $message = "Invalid email address.";
        }
    } elseif (isset($_POST['verification_code'])) {
        $enteredCode = $_POST['verification_code'];
        if (isset($_SESSION['verification_email']) && isset($_SESSION['verification_code'])) {
            $storedEmail = $_SESSION['verification_email'];
            $storedCode = $_SESSION['verification_code'];

            if ($enteredCode === $storedCode) {
                if (registerEmail($storedEmail)) {
                    $message = "Email " . htmlspecialchars($storedEmail) . " successfully registered!";
                    unset($_SESSION['verification_email']);
                    unset($_SESSION['verification_code']);
                } else {
                    $message = "Failed to register email.";
                }
            } else {
                $message = "Invalid verification code.";
            }
        } else {
            $message = "Please enter your email first to get a verification code.";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>GitHub Timeline Subscription</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
    <h1>Subscribe to GitHub Timeline Updates</h1>

    <?php if (!empty($message)): ?>
        <p style="color: green;"><?php echo htmlspecialchars($message); ?></p>
    <?php endif; ?>

    <?php if (!isset($_SESSION['verification_email'])): ?>
        <h2>Register Your Email</h2>
        <form method="POST">
            <label for="email">Email:</label>
            <input type="email" name="email" id="email" required>
            <button type="submit" id="submit-email">Submit</button>
        </form>
    <?php else: ?>
        <h2>Verify Your Email</h2>
        <p>A verification code has been sent to <?php echo htmlspecialchars($_SESSION['verification_email']); ?>.</p>
        <form method="POST">
            <label for="verification_code">Verification Code:</label>
            <input type="text" name="verification_code" id="verification_code" maxlength="6" required>
            <button type="submit" id="submit-verification">Verify</button>
        </form>
    <?php endif; ?>

</body>
</html>
