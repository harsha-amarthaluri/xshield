#!/bin/bash

# Start cron daemon
service cron start

# Run Apache in foreground
exec apache2-foreground
