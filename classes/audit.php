<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace local_aiforumassist;

use local_aicourseindex\ai\result;

/**
 * The forum's entries in the audit log of AI Course Index: every AI call and every teacher decision, linked to
 * the draft they are about.
 *
 * @package    local_aiforumassist
 * @copyright  2026 Hernán Díaz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class audit {
    /** Component of this plugin's entries in the log. */
    public const COMPONENT = 'local_aiforumassist';

    /**
     * Record an AI call.
     *
     * @param int $courseid Course.
     * @param string $action answer | reminder | preview.
     * @param string $prompt Prompt sent (student names already replaced).
     * @param result $result Outcome of the call.
     * @param int $draftid Draft it produced, if any.
     * @param int $userid Teacher who made the call (a preview), or 0 for the assistant's own work.
     * @return int Log row id.
     */
    public static function ai_call(
        int $courseid,
        string $action,
        string $prompt,
        result $result,
        int $draftid = 0,
        int $userid = 0
    ): int {
        return \local_aicourseindex\audit::ai_call(self::COMPONENT, $courseid, $action, $prompt, $result, $draftid, $userid);
    }

    /**
     * Link a logged call to the draft it produced.
     *
     * @param int $logid Log row.
     * @param int $draftid Draft.
     */
    public static function set_draft(int $logid, int $draftid): void {
        \local_aicourseindex\audit::set_item($logid, $draftid);
    }

    /**
     * Record a teacher's decision on a draft.
     *
     * @param \stdClass $draft The draft.
     * @param string $action publish | discard.
     * @param int $userid Teacher.
     */
    public static function decision(\stdClass $draft, string $action, int $userid): void {
        \local_aicourseindex\audit::record(self::COMPONENT, (int) $draft->courseid, $action, (int) $draft->id, $userid);
    }

    /**
     * AI calls made to answer questions in a course since a moment, for the daily limit.
     *
     * @param int $courseid Course.
     * @param int $since Timestamp.
     * @return int
     */
    public static function answer_calls_since(int $courseid, int $since): int {
        return \local_aicourseindex\audit::count_since(self::COMPONENT, $courseid, 'answer', $since);
    }

    /**
     * Remove the texts sent to the AI about some drafts (they quote the student's question), keeping the entries.
     *
     * @param int[] $draftids Drafts.
     */
    public static function forget_drafts(array $draftids): void {
        \local_aicourseindex\audit::forget_items(self::COMPONENT, $draftids);
    }
}
