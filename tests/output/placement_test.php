<?php
// This file is part of Moodle - https://moodle.org/
// SPDX-License-Identifier: GPL-3.0-or-later
/**
 * Tests for caller-owned placement of the native course rating widget.
 * @package tool_courserating
 * @copyright 2026 Andreas Giesen <andreas@108design.com>
 * @license https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
namespace tool_courserating\output;

use core\hook\output\before_footer_html_generation;
use tool_courserating\constants;

/** Caller-owned placement keeps the existing provider's output and permission boundaries. */
#[\PHPUnit\Framework\Attributes\CoversClass(renderer::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(placement::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\tool_courserating\local\hooks\output\before_footer_html_generation::class)]
final class placement_test extends \advanced_testcase {
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        set_config(constants::SETTING_RATINGMODE, constants::RATEBY_ANYTIME, 'tool_courserating');
        set_config(constants::SETTING_DISPLAYEMPTY, 1, 'tool_courserating');
    }

    /** Prepare a real course page using the existing provider and renderer. */
    private function prepare_page(\stdClass $course): renderer {
        global $PAGE;
        $PAGE = new \moodle_page();
        $PAGE->set_course($course);
        $PAGE->set_context(\context_course::instance($course->id));
        $PAGE->set_url('/course/view.php', ['id' => $course->id]);
        $PAGE->set_pagelayout('course');
        return $PAGE->get_renderer('tool_courserating');
    }

    /** Without an inline caller, the original automatic output is retained. */
    public function test_default_output_is_unchanged(): void {
        global $PAGE;
        $course = $this->getDataGenerator()->create_course();
        $renderer = $this->prepare_page($course);
        $this->assertFalse(placement::is_claimed($course->id));
        $hook = new before_footer_html_generation($PAGE->get_renderer('core'));
        \tool_courserating\local\hooks\output\before_footer_html_generation::callback($hook);
        $this->assertStringContainsString('tool_courserating-widget', $hook->get_output());
        $this->assertStringContainsString('data-parentelement="#page-header"', $hook->get_output());
    }

    /** An inline caller gets the native widget once, without an automatic second output. */
    public function test_inline_output_replaces_automatic_output_once(): void {
        global $PAGE, $DB;
        $course = $this->getDataGenerator()->create_course();
        $student = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($student->id, $course->id, 'student');
        $this->getDataGenerator()->get_plugin_generator('tool_courserating')
            ->create_rating($student->id, $course->id, 4, '<p>Existing course review.</p>');
        $renderer = $this->prepare_page($course);
        $before = $DB->get_records('tool_courserating_rating');
        $this->assertNotEmpty($before);
        $html = $renderer->course_rating_inline($course->id);
        $this->assertStringContainsString('tool_courserating-widget', $html);
        $this->assertStringContainsString('data-parentelement=""', $html);
        $this->assertTrue(placement::is_claimed($course->id));
        $this->assertSame('', $renderer->course_rating_inline($course->id));
        $hook = new before_footer_html_generation($PAGE->get_renderer('core'));
        \tool_courserating\local\hooks\output\before_footer_html_generation::callback($hook);
        $this->assertSame('', $hook->get_output());
        $this->assertEquals($before, $DB->get_records('tool_courserating_rating'));
    }

    /** Automatic placement must target its own widget when another course is rendered inline first. */
    public function test_automatic_move_targets_its_own_widget(): void {
        global $PAGE;
        $course = $this->getDataGenerator()->create_course();
        $other = $this->getDataGenerator()->create_course();
        $renderer = $this->prepare_page($course);
        $inline = $renderer->course_rating_inline($other->id);
        $hook = new before_footer_html_generation($PAGE->get_renderer('core'));
        \tool_courserating\local\hooks\output\before_footer_html_generation::callback($hook);
        $automatic = $hook->get_output();
        $this->assertSame(1, preg_match('/id="([^"]+-widget)"/', $inline, $inlineid));
        $this->assertSame(1, preg_match('/id="([^"]+-widget)"/', $automatic, $automaticid));
        $this->assertNotSame($inlineid[1], $automaticid[1]);
        $this->assertStringContainsString('data-courseid="' . $course->id . '"', $automatic);
        $js = $PAGE->requires->get_end_code();
        $this->assertStringContainsString('document.getElementById("' . $automaticid[1] . '")', $js);
        $this->assertStringNotContainsString('document.getElementById("' . $inlineid[1] . '")', $js);
        $this->assertStringNotContainsString('document.querySelector(".tool_courserating-widget")', $js);
    }

    /** Disabled ratings neither render nor claim output. */
    public function test_disabled_output_does_not_claim(): void {
        $course = $this->getDataGenerator()->create_course();
        set_config(constants::SETTING_RATINGMODE, constants::RATEBY_NOONE, 'tool_courserating');
        set_config(constants::SETTING_PERCOURSE, 0, 'tool_courserating');
        $renderer = $this->prepare_page($course);
        $this->assertSame('', $renderer->course_rating_inline($course->id));
        $this->assertFalse(placement::is_claimed($course->id));
    }

    /** A template containing neither stars nor a rating action must not claim an empty inline location. */
    public function test_empty_widget_does_not_claim(): void {
        $course = $this->getDataGenerator()->create_course();
        set_config(constants::SETTING_DISPLAYEMPTY, 0, 'tool_courserating');
        $this->setGuestUser();
        $renderer = $this->prepare_page($course);
        $this->assertSame('', $renderer->course_rating_inline($course->id));
        $this->assertFalse(placement::is_claimed($course->id));
        $this->assertStringContainsString('tool_courserating-widget', $renderer->course_rating_block($course->id));
    }

    /** Inline placement must not bypass the existing visibility permission. */
    public function test_inaccessible_course_does_not_claim(): void {
        $course = $this->getDataGenerator()->create_course(['visible' => 0]);
        $this->setGuestUser();
        $renderer = $this->prepare_page($course);
        $this->assertSame('', $renderer->course_rating_inline($course->id));
        $this->assertFalse(placement::is_claimed($course->id));
    }

    /** Claims belong to a page object and cannot suppress another course or subsequent page. */
    public function test_claim_is_scoped_to_page_and_course(): void {
        $course = $this->getDataGenerator()->create_course();
        $other = $this->getDataGenerator()->create_course();
        $renderer = $this->prepare_page($course);
        $this->assertNotSame('', $renderer->course_rating_inline($course->id));
        $this->assertFalse(placement::is_claimed($other->id));
        $renderer = $this->prepare_page($course);
        $this->assertFalse(placement::is_claimed($course->id));
        $this->assertNotSame('', $renderer->course_rating_inline($course->id));
    }
}
