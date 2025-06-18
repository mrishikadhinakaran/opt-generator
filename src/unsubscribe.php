<?php
require_once 'functions.php';

session_start();

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['unsubscribe_email'])) {
        $email = filter_var($_POST['unsubscribe_email'], FILTER_SANITIZE_EMAIL);
        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            if (!isEmailRegistered($email)) {
                $message = "Email is not registered.";
            } else {
                $verificationCode = generateVerificationCode();
                $_SESSION['unsubscribe_email'] = $email;
                $_SESSION['unsubscribe_verification_code'] = $verificationCode;

                // Simulate sending confirmation email with code
                $subject = "Confirm Unsubscription";
                $body = "<p>To confirm unsubscription, use this code: <strong>" . htmlspecialchars($verificationCode) . "</strong></p>";
                $headers = "From: no-reply@example.com\r\n";
                $headers .= "MIME-Version: 1.0\r\n";
                $headers .= "Content-type: text/html; charset=UTF-8\r\n";

                // In a real application, use mail() or a library
                if (mail($email, $subject, $body, $headers)) {
                    $message = "A confirmation code has been sent to " . htmlspecialchars($email) . ". Please enter the code below to confirm unsubscription.";
                } else {
                    $message = "Failed to send unsubscription confirmation email.";
                }
            }
        } else {
            $message = "Invalid email address.";
        }
    } elseif (isset($_POST['unsubscribe_verification_code'])) {
        $enteredCode = $_POST['unsubscribe_verification_code'];
        if (isset($_SESSION['unsubscribe_email']) && isset($_SESSION['unsubscribe_verification_code'])) {
            $storedEmail = $_SESSION['unsubscribe_email'];
            $storedCode = $_SESSION['unsubscribe_verification_code'];

            if ($enteredCode === $storedCode) {
                if (unsubscribeEmail($storedEmail)) {
                    $message = "Email " . htmlspecialchars($storedEmail) . " successfully unsubscribed!";
                    unset($_SESSION['unsubscribe_email']);
                    unset($_SESSION['unsubscribe_verification_code']);
                } else {
                    $message = "Failed to unsubscribe email.";
                }
            } else {
                $message = "Invalid confirmation code.";
            }
        } else {
            $message = "Please enter your email first to unsubscribe.";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Unsubscribe from GitHub Timeline Updates</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
    <h1>Unsubscribe from GitHub Timeline Updates</h1>

    <?php if (!empty($message)): ?>
        <p style="color: green;"><?php echo htmlspecialchars($message); ?></p>
    <?php endif; ?>

    <?php if (!isset($_SESSION['unsubscribe_email'])): ?>
        <h2>Unsubscribe</h2>
        <form method="POST">
            <label for="unsubscribe_email">Email:</label>
            <input type="email" name="unsubscribe_email" id="unsubscribe_email" required>
            <button type="submit" id="submit-unsubscribe">Unsubscribe</button>
        </form>
    <?php else: ?>
        <h2>Confirm Unsubscription</h2>
        <p>A confirmation code has been sent to <?php echo htmlspecialchars($_SESSION['unsubscribe_email']); ?>.</p>
        <form method="POST">
            <label for="unsubscribe_verification_code">Confirmation Code:</label>
            <input type="text" name="unsubscribe_verification_code" id="unsubscribe_verification_code" required>
            <button type="submit" id="verify-unsubscribe">Verify</button>
        </form>
    <?php endif; ?>

</body>
</html>
