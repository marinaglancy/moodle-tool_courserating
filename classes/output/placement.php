<?php
// This file is part of Moodle - https://moodle.org/
// SPDX-License-Identifier: GPL-3.0-or-later
/**
 * Request-local ownership of the course rating widget's output.
 * @package tool_courserating
 * @copyright 2026 Andreas Giesen <andreas@108design.com>
 * @license https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
namespace tool_courserating\output;

defined('MOODLE_INTERNAL') || die();

/** An explicit inline output replaces the automatic output on this page only. */
final class placement {
    private static ?\moodle_page $page = null;
    private static array $claimed = [];

    /** A new PAGE object must never inherit another page's output claim. */
    public static function is_claimed(int $courseid): bool {
        global $PAGE;
        return self::$page === $PAGE && !empty(self::$claimed[$courseid]);
    }

    /** Called only after the permission-checked renderer produced non-empty inline output. */
    public static function claim(int $courseid): void {
        global $PAGE;
        if (self::$page !== $PAGE) {
            self::$page = $PAGE;
            self::$claimed = [];
        }
        self::$claimed[$courseid] = true;
    }
}
