<?php

/**
 * Generate a 6-digit numeric verification code.
 */
function generateVerificationCode(): string {
    // Generate a random 6-digit number
    return str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
}

/**
 * Check if an email is already registered.
 */
function isEmailRegistered(string $email): bool {
    $file = __DIR__ . '/registered_emails.txt';
    if (!file_exists($file)) {
        return false; // File doesn't exist, so email can't be registered
    }

    $emails = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

    if ($emails === false) {
        return false; // Could not read file
    }

    return in_array(trim($email), array_map('trim', $emails));
}

/**
 * Register an email by storing it in a file.
 */
function registerEmail(string $email): bool {
  $file = __DIR__ . '/registered_emails.txt';
    // Check if email is already registered
    if (isEmailRegistered($email)) {
        // In a cron job or background process, use error_log instead of echo
        if (php_sapi_name() === 'cli') {
            error_log("[" . date('Y-m-d H:i:s') . "] Email " . $email . " is already registered.");
        } else {
            echo "Email " . htmlspecialchars($email) . " is already registered.\n";
        }
        return false;
    }

    // Append email to the file
    $result = file_put_contents($file, $email . "\n", FILE_APPEND | LOCK_EX);

    return $result !== false;
}

/**
 * Unsubscribe an email by removing it from the list.
 */
function unsubscribeEmail(string $email): bool {
  $file = __DIR__ . '/registered_emails.txt';
    // Read all emails from the file
    $emails = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

    if ($emails === false) {
        // In a cron job or background process, use error_log instead of echo
        if (php_sapi_name() === 'cli') {
            error_log("[" . date('Y-m-d H:i:s') . "] Could not read registered emails file for unsubscription: " . $file);
        } else {
            echo "Could not read registered emails file for unsubscription.\n";
        }
        return false; // Could not read file
    }

    // Filter out the email to unsubscribe
    $updatedEmails = array_filter($emails, function($registeredEmail) use ($email) {
        return trim($registeredEmail) !== trim($email);
    });

    // If the number of emails is the same, the email was not found
    if (count($emails) === count($updatedEmails)) {
        // In a cron job or background process, use error_log instead of echo
        if (php_sapi_name() === 'cli') {
            error_log("[" . date('Y-m-d H:i:s') . "] Email " . $email . " not found in the registered list for unsubscription.");
        } else {
            echo "Email " . htmlspecialchars($email) . " not found in the registered list.\n";
        }
        return false;
    }

    // Write the updated list back to the file
    $result = file_put_contents($file, implode("\n", $updatedEmails) . "\n", LOCK_EX);

    return $result !== false;
}

/**
 * Send a verification code to an email.
 */
function sendVerificationEmail(string $email, string $code): bool {
    $subject = "Your Verification Code";
    $body = "<p>Your verification code is: <strong>" . htmlspecialchars($code) . "</strong></p>";
    $headers = "From: no-reply@example.com\r\n";
    $headers .= "MIME-Version: 1.0\r\n";
    $headers .= "Content-type: text/html; charset=UTF-8\r\n";

    // Log the verification code for testing purposes
    error_log("[" . date('Y-m-d H:i:s') . "] Sending verification code to " . $email . ": " . $code);

    // Use mail() function - Note: This requires a configured mail server
    return mail($email, $subject, $body, $headers);
}

/**
 * Fetch GitHub timeline.
 */
function fetchGitHubTimeline() {
    // Fetch latest data from https://www.github.com/timeline
    // Note: The actual GitHub public timeline API is deprecated.
    // A real implementation would likely use the Events API for a specific user or repository,
    // or fetch from a different source if a global timeline is needed.
    // For this example, we'll return dummy data as fetching the global timeline
    // directly from the URL is not a standard API method and might not work reliably.

    // Example using file_get_contents (requires allow_url_fopen enabled)
    // $url = "https://github.com/timeline.json"; // This endpoint is deprecated and may not work
    // $data = @file_get_contents($url); // Using @to suppress errors if fetching fails
    // return $data ? json_decode($data, true) : [];

    // Returning dummy data for demonstration
    return [
        ['type' => 'PushEvent', 'actor' => ['display_login' => 'testuser1'], 'repo' => ['name' => 'user/repo1']],
        ['type' => 'CreateEvent', 'actor' => ['display_login' => 'testuser2'], 'repo' => ['name' => 'user/repo2']],
        // Add more dummy events as needed
    ];
}

/**
 * Format GitHub timeline data. Returns a valid HTML sting.
 */
function formatGitHubData(array $data): string {
    // Convert fetched data into formatted HTML table
    $html = "<h2>GitHub Timeline Updates</h2>";
    if (empty($data)) {
        $html .= "<p>No recent activity.</p>";
        return $html;
    }

    $html .= "<table border=\"1\">";
    $html .= "<tr><th>Event</th><th>User</th></tr>";

    foreach ($data as $event) {
        $eventType = htmlspecialchars($event['type'] ?? 'Unknown Event');
        $user = htmlspecialchars($event['actor']['display_login'] ?? 'N/A');
        // You can add more details here based on event type if needed

        $html .= "<tr>";
        $html .= "<td>" . $eventType . "</td>";
        $html .= "<td>" . $user . "</td>";
        $html .= "</tr>";
    }

    $html .= "</table>";

    return $html;
}

/**
 * Send the formatted GitHub updates to registered emails.
 */
function sendGitHubUpdatesToSubscribers(): void {
  $file = __DIR__ . '/registered_emails.txt';
    // Fetch and format the latest timeline data
    $timelineData = fetchGitHubTimeline();
    $formattedUpdates = formatGitHubData($timelineData);

    // Read registered emails
    $emails = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

    if ($emails === false) {
        // Log error instead of echoing in a cron job
        error_log("[" . date('Y-m-d H:i:s') . "] Could not read registered emails file: " . $file);
        return;
    }

    // Send updates to each registered email
    $subject = "Latest GitHub Updates";
    $headers = "From: no-reply@example.com\r\n";
    $headers .= "MIME-Version: 1.0\r\n";
    $headers .= "Content-type: text/html; charset=UTF-8\r\n";

    foreach ($emails as $email) {
        $email = trim($email);
        if (!empty($email)) {
            // Add unsubscribe link to the email body
            $unsubscribeLink = "http://localhost:8000/unsubscribe.php"; // TODO: Replace with actual URL
            $emailBody = $formattedUpdates . "\n<p><a href=\"" . htmlspecialchars($unsubscribeLink) . "\" id=\"unsubscribe-button\">Unsubscribe</a></p>";

            // Use mail() function - Note: This requires a configured mail server
            if (mail($email, $subject, $emailBody, $headers)) {
                // Log success
                error_log("[" . date('Y-m-d H:i:s') . "] Sent GitHub updates to " . $email);
            } else {
                // Log failure
                error_log("[" . date('Y-m-d H:i:s') . "] Failed to send GitHub updates to " . $email);
            }
        }
    }
}
