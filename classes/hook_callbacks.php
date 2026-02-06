<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace tool_registrationrules;

use mod_forum\hook\after_post_form_definition;
use mod_forum\hook\post_form_validation;
use tool_registrationrules\local\rule_checker;

/**
 * Hook callbacks for tool_registrationrules.
 *
 * @package   tool_registrationrules
 * @copyright 2026
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hook_callbacks {
    /**
     * Check if the current user should bypass forum captcha rules.
     *
     * @return bool
     */
    private static function should_bypass_forum_rules(): bool {
        global $PAGE;

        if (empty($PAGE) || empty($PAGE->context)) {
            return false;
        }

        return has_capability('mod/forum:postwithoutthrottling', $PAGE->context);
    }

    /**
     * Extend the forum post form using configured rule instances.
     *
     * @param after_post_form_definition $hook
     * @return void
     * @throws \coding_exception
     * @throws \dml_exception
     */
    public static function after_post_form_definition(after_post_form_definition $hook): void {
        if (!get_config('tool_registrationrules', 'enable')) {
            return;
        }
        if (self::should_bypass_forum_rules()) {
            return;
        }

        $rulechecker = rule_checker::get_instance('forum_post_form');
        $rulechecker->add_error_field($hook->mform);
        $rulechecker->extend_forum_post_form($hook->mform);
    }

    /**
     * Validate the forum post form using configured rule instances.
     *
     * @param post_form_validation $hook
     * @return void
     * @throws \coding_exception
     */
    public static function post_form_validation(post_form_validation $hook): void {
        if (!get_config('tool_registrationrules', 'enable')) {
            return;
        }
        if (self::should_bypass_forum_rules()) {
            return;
        }

        $rulechecker = rule_checker::get_instance('forum_post_form');
        $rulechecker->validate_forum_post_form($hook->data);

        if ($rulechecker->is_registration_allowed()) {
            return;
        }

        if (get_config('tool_registrationrules', 'loggingonly')) {
            return;
        }

        $hook->add_errors($rulechecker->get_all_messages());
    }

}
