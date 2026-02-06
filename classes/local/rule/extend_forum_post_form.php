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

namespace tool_registrationrules\local\rule;

use MoodleQuickForm;

/**
 * Rule plugins must implement this interface if they wish to extend the forum post form.
 *
 * @package   tool_registrationrules
 * @copyright 2026 Catalyst IT Europe {@link https://www.catalyst-eu.net}
 *            2026 eDaktik GmbH {@link https://www.edaktik.at/}
 *            2026 lern.link GmbH {@link https://lern.link/}
 *            2026 University of Strathclyde {@link https://www.strath.ac.uk}
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
interface extend_forum_post_form {
    /**
     * Inject additional fields into the forum post form for usage by the rule instance after submission.
     *
     * @param MoodleQuickForm $mform
     * @return void
     */
    public function extend_form(MoodleQuickForm $mform): void;
}
