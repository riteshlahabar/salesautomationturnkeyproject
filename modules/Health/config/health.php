<?php

return [
    // The worker takes the oldest job first. 5 to 10 businesses a day never need this long.
    'longest_wait_minutes' => 360,

    'smallest_free_disk_megabytes' => 2048,

    // The folder deploy/backup.sh writes to. One backup a day, and two hours to spare.
    'backup_dir' => env('BACKUP_DIR'),
    'oldest_backup_hours' => 26,
];
