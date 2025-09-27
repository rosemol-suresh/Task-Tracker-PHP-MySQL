<?php
// includes/functions.php

/**
 * Generates a consistent color from a predefined palette based on a string.
 * This is the PHP equivalent of the JavaScript function used in the weekly view.
 *
 * @param string $str The input string (e.g., project name).
 * @return string The hex color code.
 */
function getColorForString($str) {
    // This palette should match the one in your timesheet.php JavaScript
    $colors = ["#4A90E2", "#50E3C2", "#F5A623", "#9013FE", "#7ED321", "#D0021B", "#BD10E0"];
    
    // *** CHANGE IS HERE ***
    // Use the standard CRC32 hash algorithm for consistency with JavaScript.
    $hash = crc32($str);
    $index = abs($hash) % count($colors);
    return $colors[$index];
}


/**
 * Formats a duration in seconds into a human-readable H:i:s format.
 * This is used by both the Daily view and the Weekly API.
 * Example: 3661 seconds becomes "1:01:01"
 *
 * @param int $seconds The total duration in seconds.
 * @return string The formatted time string.
 */
function format_duration($seconds) {
    if ($seconds < 0) {
        $seconds = 0;
    }
    $hours = floor($seconds / 3600);
    $minutes = floor(($seconds % 3600) / 60);
    $seconds = $seconds % 60;
    
    // Use sprintf to ensure two digits for minutes and seconds (e.g., 01, 09)
    return sprintf("%d:%02d:%02d", $hours, $minutes, $seconds);
}

/**
 * Calculates the total duration from an array of time entry records.
 * This is used in the Daily view to show the total for each day.
 *
 * @param array $entries An array of time entry data from the database.
 * @return string The formatted total time string.
 */
function format_total_duration($entries) {
    $total_seconds = 0;
    foreach ($entries as $entry) {
        $start = strtotime($entry['start_time']);
        $end = strtotime($entry['end_time']);
        
        // Only add to the total if the end time is after the start time
        if ($end > $start) {
            $total_seconds += ($end - $start);
        }
    }
    return format_duration($total_seconds);
}
?>