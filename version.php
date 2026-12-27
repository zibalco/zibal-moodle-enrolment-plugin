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
 * zibal enrolment plugin version specification.
 *
 * @package    enrol_zibal
 * @copyright  2020 Zibal<zibal.ir>
 * @author     Yahya Kangi
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$plugin->version   = 2026122700;        // The current plugin version (Date: YYYYMMDDXX).
$plugin->requires  = 2020061500;        // Moodle 3.9.0 (LTS) or later.
$plugin->supported = [39, 503];         // Tested on every Moodle branch from 3.9 to 5.3 (PHP 7.2 to 8.4, 8.5 best effort).
$plugin->component = 'enrol_zibal';     // Full name of the plugin (used for diagnostics).
$plugin->release   = '2.1.0';
