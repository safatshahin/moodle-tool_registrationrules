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

namespace registrationrule_cloudflareturnstile;

use coding_exception;
use curl;
use MoodleQuickForm;
use stdClass;
use tool_registrationrules\local\logger\log_info;
use tool_registrationrules\local\rule\captcha_rule;
use tool_registrationrules\local\rule\context_applicable;
use tool_registrationrules\local\rule\extend_forum_post_form;
use tool_registrationrules\local\rule\extend_forgot_password_form;
use tool_registrationrules\local\rule\extend_signup_form;
use tool_registrationrules\local\rule\forgot_password_trait;
use tool_registrationrules\local\rule\instance_configurable;
use tool_registrationrules\local\rule\plugin_configurable;
use tool_registrationrules\local\rule\post_data_check;
use tool_registrationrules\local\rule_check_result;
use tool_registrationrules\local\rule\rule_interface;
use tool_registrationrules\local\rule\rule_trait;

/**
 * Registration rule restricting registrations based on Cloudflare Turnstile detecting human and automated threats.
 *
 * For further information see {@link https://developers.cloudflare.com/turnstile}
 *
 * @package   registrationrule_cloudflareturnstile
 * @copyright 2025 Catalyst IT Europe {@link https://www.catalyst-eu.net}
 *            2025 eDaktik GmbH {@link https://www.edaktik.at/}
 *            2025 lern.link GmbH {@link https://lern.link/}
 *            2025 University of Strathclyde {@link https://www.strath.ac.uk}
 * @author    Dale Davies <dale.davies@catalyst-eu.net>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class rule implements rule_interface, extend_signup_form, extend_forum_post_form, plugin_configurable, post_data_check,
        captcha_rule, extend_forgot_password_form, instance_configurable, context_applicable {
    use rule_trait, forgot_password_trait;

    /** @var string Applies to signup form only. */
    public const SCOPE_SIGNUP = 'signup';

    /** @var string Applies to forum post form only. */
    public const SCOPE_FORUM = 'forum';

    /** @var string Applies to both signup and forum post forms. */
    public const SCOPE_BOTH = 'both';

    /** @var stdClass rule plugin instance config. */
    protected stdClass $instanceconfig;

    /**
     * Set rule instance config object.
     *
     * @param stdClass $instanceconfig
     * @return void
     */
    public function set_instance_config(stdClass $instanceconfig): void {
        $this->instanceconfig = $instanceconfig;
    }

    /**
     * Get rule instance config object.
     *
     * @return stdClass
     */
    public function get_instance_config(): stdClass {
        return $this->instanceconfig;
    }

    /**
     * Return an array of settings fields names used to extend the instance
     * settings form via extend_settings_form().
     *
     * @return array
     */
    public static function get_instance_settings_fields(): array {
        return [
            'scope',
        ];
    }

    /**
     * Inject rule type specific settings into basic rule settings form if the type needs additional configuration.
     *
     * @param MoodleQuickForm $mform
     * @return void
     */
    public static function extend_settings_form(MoodleQuickForm $mform): void {
        $mform->addElement(
            'select',
            'scope',
            get_string('scope', 'registrationrule_cloudflareturnstile'),
            [
                self::SCOPE_SIGNUP => get_string('scope:signup', 'registrationrule_cloudflareturnstile'),
                self::SCOPE_FORUM => get_string('scope:forum', 'registrationrule_cloudflareturnstile'),
                self::SCOPE_BOTH => get_string('scope:both', 'registrationrule_cloudflareturnstile'),
            ]
        );
        $mform->setDefault('scope', self::SCOPE_SIGNUP);
        $mform->addHelpButton('scope', 'scope', 'registrationrule_cloudflareturnstile');
    }

    /**
     * Determine if the rule applies to the given context.
     *
     * @param string $context
     * @return bool
     */
    public function applies_to_context(string $context): bool {
        $scope = $this->instanceconfig->scope ?? self::SCOPE_SIGNUP;
        if ($scope === self::SCOPE_BOTH) {
            return in_array($context, ['signup_form', 'forum_post_form'], true);
        }

        if ($scope === self::SCOPE_FORUM) {
            return $context === 'forum_post_form';
        }

        return $context === 'signup_form';
    }

    /**
     * Inject additional fields into the signup form for usage by the rule instance after submission.
     *
     * @param MoodleQuickForm $mform
     * @return void
     */
    public function extend_form(MoodleQuickForm $mform): void {
        // Return early if the config has not been set.
        if (!static::is_plugin_configured()) {
            return;
        }

        $html = $this->build_turnstile_html();
        $mform->addElement('hidden', 'cf-turnstile-response', '');
        $mform->setType('cf-turnstile-response', PARAM_TEXT);
        $mform->addElement('html', $html);
    }

    /**
     * Get Turnstile HTML for in-page reply forms.
     *
     * @return string
     */
    public function get_inpage_reply_html(): string {
        if (!static::is_plugin_configured()) {
            return '';
        }

        return $this->build_turnstile_html();
    }

    /**
     * Build the Turnstile HTML snippet.
     *
     * @param bool $includehidden
     * @return string
     */
    private function build_turnstile_html(): string {
        $sitekey = get_config('registrationrule_cloudflareturnstile', 'cf_sitekey');
        if (!$sitekey) {
            return '';
        }

        // This is the basic JS for turnstile.
        $html = '<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>';

        // But we also need to add the HTML for the result.
        $sitekey = htmlspecialchars($sitekey, ENT_COMPAT);
        $html .= '<div class="cf-turnstile" data-sitekey="' . $sitekey . '"></div>';

        return $html;
    }

    /**
     * Perform rule's checks based on form input and user behaviour after signup form is submitted.
     *
     * @param array $data the data array from submitted form values.
     * @return rule_check_result a rule_check_result object.
     * @throws coding_exception
     */
    public function post_data_check(array $data): rule_check_result {
        $secret = get_config('registrationrule_cloudflareturnstile', 'cf_secret');
        // Return early if the config has not been set.
        if (!$secret) {
            return null;
        }
        $postparams = [
            'secret' => $secret,
            'response' => $data['cf-turnstile-response'],
            'remoteip' => getremoteaddr(),
        ];

        // Call the turnstile API for validation.
        $curl = new curl();
        $curl->setopt([
            'CURLOPT_CONNECTTIMEOUT' => 2,
            'CURLOPT_TIMEOUT' => 2,
        ]);
        $response = $curl->post(
            'https://challenges.cloudflare.com/turnstile/v0/siteverify',
            $postparams
        );

        // If either the API call was unseuccessful, the json could not be decoded
        // or for some reason it does not contain the expected success field.
        if ($curl->get_errno() || !($response = json_decode($response)) || !isset($response->success)) {
            return $this->deny(
                score: $this->get_fallbackpoints(),
                feedbackmessage: get_string('fallbackfailuremessage', 'registrationrule_cloudflareturnstile'),
                loginfo: new log_info($this, get_string('logmessage', 'registrationrule_cloudflareturnstile'))
            );
        }

        // The captcha failed so deny registration.
        if (!$response->success) {
            return $this->deny(
                score: $this->get_points(),
                validationmessages: [
                    'tool_registrationrules_errors' => get_string('failuremessage', 'registrationrule_cloudflareturnstile'),
                ],
            );
        }

        // We got to this point so the captcha check passed.
        return $this->allow();
    }

    /**
     * Confirm if the rule plugin has been properly configured.
     *
     * @return boolean
     */
    public static function is_plugin_configured(): bool {
        $secret = get_config('registrationrule_cloudflareturnstile', 'cf_secret');
        $sitekey = get_config('registrationrule_cloudflareturnstile', 'cf_sitekey');
        if (!$secret || !$sitekey) {
            return false;
        }

        return true;
    }

    /**
     * Inject additional fields into the forgot password form.
     *
     * @param MoodleQuickForm $mform
     * @return void
     */
    public function extend_forgot_password_form(MoodleQuickForm $mform): void {
        $mform->addElement('header', 'captcha', '', '');
        $this->extend_form($mform);
    }

    /**
     * Perform rule's checks after signup form is submitted.
     *
     * @param array $data the data array from submitted form values.
     * @return rule_check_result a rule_check_result object.
     */
    public function validate_forgot_password_form(array $data): rule_check_result {
        return $this->post_data_check($data);
    }
}
