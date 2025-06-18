#!/bin/bash

# Get the directory of the script
SCRIPT_DIR="$( cd "$( dirname "${BASH_SOURCE[0]}" )" &> /dev/null && pwd )"

# Define the path to the cron.php file
CRON_SCRIPT="$SCRIPT_DIR/cron.php"

# Define the cron job command
# This command executes the cron.php script using the PHP interpreter
CRON_COMMAND="/usr/bin/env php $CRON_SCRIPT"

# Define the cron schedule (every 5 minutes)
CRON_SCHEDULE="*/5 * * * *"

# Create a temporary file to hold the current crontab
crontab -l > /tmp/my_crontab 2>/dev/null

# Check if the cron job already exists
if grep -q "$CRON_COMMAND" /tmp/my_crontab; then
    echo "Cron job for $CRON_SCRIPT already exists."
else
    # Add the new cron job to the temporary file
    echo "$CRON_SCHEDULE $CRON_COMMAND" >> /tmp/my_crontab
    # Install the updated crontab
    crontab /tmp/my_crontab
    echo "Cron job added for $CRON_SCRIPT"
fi

# Clean up the temporary file
rm /tmp/my_crontab
