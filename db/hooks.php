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

/**
 * Hook callbacks for registration rules.
 *
 * @package    tool_registrationrules
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$callbacks = [
    [
        'hook' => \mod_forum\hook\after_post_form_definition::class,
        'callback' => [\tool_registrationrules\hook_callbacks::class, 'after_post_form_definition'],
    ],
    [
        'hook' => \mod_forum\hook\post_form_validation::class,
        'callback' => [\tool_registrationrules\hook_callbacks::class, 'post_form_validation'],
    ],
    [
        'hook' => \mod_forum\hook\inpage_reply_captcha::class,
        'callback' => [\tool_registrationrules\hook_callbacks::class, 'inpage_reply_captcha'],
    ],
];
