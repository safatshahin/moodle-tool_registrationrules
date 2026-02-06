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

/**
 * Rules implementing this interface can determine if they apply to a context.
 *
 * @package   tool_registrationrules
 * @copyright 2026 Catalyst IT Europe {@link https://www.catalyst-eu.net}
 *            2026 eDaktik GmbH {@link https://www.edaktik.at/}
 *            2026 lern.link GmbH {@link https://lern.link/}
 *            2026 University of Strathclyde {@link https://www.strath.ac.uk}
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
interface context_applicable {
    /**
     * Determine if the rule applies to the given context.
     *
     * @param string $context
     * @return bool
     */
    public function applies_to_context(string $context): bool;
}
