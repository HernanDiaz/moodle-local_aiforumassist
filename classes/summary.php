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

use local_aiforumassist\content\retriever;

/**
 * The weekly summary for teachers who chose it instead of a notification for each answer: what the assistant
 * answered, what students said of it, what is waiting for the teacher, and what students asked about most.
 *
 * Questions that need the teacher and students who ask for a teacher are still notified one by one.
 *
 * @package    local_aiforumassist
 * @copyright  2026 Hernán Díaz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class summary {
    /** Most materials listed. */
    private const TOP_MATERIALS = 5;

    /** Most words listed. */
    private const TOP_WORDS = 8;

    /**
     * Send the summaries that are due: courses that chose them and got none in the last six days.
     *
     * @param int $now Current time.
     * @return int[] Course id => teachers notified, for the courses that had something to tell.
     */
    public static function send_due(int $now): array {
        global $DB;
        $sent = [];
        $configs = $DB->get_records_select(
            'local_aiforumassist_course',
            'enabled = 1 AND summary = 1 AND lastsummary < ?',
            [$now - 6 * DAYSECS]
        );
        foreach ($configs as $config) {
            $course = $DB->get_record('course', ['id' => $config->courseid]);
            if (!$course || !availability::is_available_in_course($course)) {
                continue;
            }
            $stats = self::stats($course, max((int) $config->lastsummary, $now - WEEKSECS), $now);
            $DB->set_field('local_aiforumassist_course', 'lastsummary', $now, ['id' => $config->id]);
            if ($stats) {
                $sent[(int) $course->id] = notifier::summary($course, fn(string $lang) => self::render($course, $stats, $lang));
            }
        }
        return $sent;
    }

    /**
     * What the assistant did in a course in a period.
     *
     * @param \stdClass $course The course.
     * @param int $since Start of the period.
     * @param int $until End of the period.
     * @return array|null Null when it did nothing.
     */
    public static function stats(\stdClass $course, int $since, int $until): ?array {
        global $DB;
        $drafts = $DB->get_records_select(
            'local_aiforumassist_draft',
            "courseid = :courseid AND kind <> 'reminder' AND timecreated >= :since AND timecreated < :until",
            ['courseid' => $course->id, 'since' => $since, 'until' => $until]
        );
        if (!$drafts) {
            return null;
        }
        $stats = [
            'since' => $since, 'until' => $until, 'posted' => 0, 'drafted' => 0, 'forteacher' => 0,
            'helpful' => 0, 'escalated' => 0, 'materials' => [], 'words' => [],
        ];
        foreach ($drafts as $draft) {
            if ($draft->status === 'autoposted') {
                $stats['posted']++;
            } else if ($draft->kind === 'answer') {
                $stats['drafted']++;
            } else {
                $stats['forteacher']++;
            }
            if ($draft->feedback === feedback::HELPFUL) {
                $stats['helpful']++;
            } else if ($draft->feedback === feedback::TEACHER) {
                $stats['escalated']++;
            }
            foreach (json_decode((string) $draft->sources, true) ?: [] as $source) {
                $title = (string) ($source['title'] ?? '');
                if ($title !== '') {
                    $stats['materials'][$title] = ($stats['materials'][$title] ?? 0) + 1;
                }
            }
            $post = $DB->get_record('forum_posts', ['id' => $draft->postid], 'id, subject, message');
            $words = $post ? retriever::tokens($post->subject . ' ' . html_to_text($post->message, 0, false)) : [];
            foreach (array_unique($words) as $word) {
                $stats['words'][$word] = ($stats['words'][$word] ?? 0) + 1;
            }
        }
        arsort($stats['materials']);
        $stats['materials'] = array_slice($stats['materials'], 0, self::TOP_MATERIALS, true);
        // A word counts when it comes up in two questions or more; the assistant's name (@Tiko) and #noIA do not.
        $markers = array_flip(retriever::tokens(tiko::name() . ' noia noai sinia'));
        $stats['words'] = array_filter(
            array_diff_key($stats['words'], $markers),
            fn($count) => $count > 1
        );
        arsort($stats['words']);
        $stats['words'] = array_slice($stats['words'], 0, self::TOP_WORDS, true);
        $stats['waiting'] = $DB->count_records('local_aiforumassist_draft', ['courseid' => $course->id, 'status' => 'pending'])
            + count(feedback::waiting_for_teacher((int) $course->id));
        return $stats;
    }

    /**
     * The summary in a teacher's language.
     *
     * @param \stdClass $course The course.
     * @param array $stats From stats().
     * @param string $lang Language code.
     * @return array{0: string, 1: string, 2: string} Subject, plain text and HTML.
     */
    public static function render(\stdClass $course, array $stats, string $lang): array {
        $strings = get_string_manager();
        $str = fn(string $identifier, $a = null): string => $strings->get_string($identifier, 'local_aiforumassist', $a, $lang);
        $name = tiko::name();
        $format = $strings->get_string('strftimedate', 'langconfig', null, $lang);
        $subject = $str('summary_subject', (object) ['name' => $name, 'course' => format_string($course->fullname)]);

        // Month names follow the current language: switch to the teacher's for the dates.
        $previous = force_current_language($lang);
        try {
            $period = (object) ['from' => userdate($stats['since'], $format), 'to' => userdate($stats['until'], $format)];
        } finally {
            force_current_language($previous);
        }
        $lines = [$str('summary_period', $period)];
        $lines[] = $str('summary_posted', (object) ['name' => $name, 'count' => $stats['posted']]);
        if ($stats['helpful'] || $stats['escalated']) {
            $lines[] = $str('summary_feedback', (object) ['helpful' => $stats['helpful'], 'escalated' => $stats['escalated']]);
        }
        if ($stats['drafted']) {
            $lines[] = $str('summary_drafted', $stats['drafted']);
        }
        if ($stats['forteacher']) {
            $lines[] = $str('summary_forteacher', $stats['forteacher']);
        }
        $lines[] = $str('summary_waiting', $stats['waiting']);

        $lists = [];
        $counted = fn(array $items): array => array_map(fn($item, $count) => "$item ($count)", array_keys($items), $items);
        if ($stats['materials']) {
            $lists[$str('summary_materials', $name)] = $counted($stats['materials']);
        }
        if ($stats['words']) {
            $lists[$str('summary_words')] = [implode(', ', $counted($stats['words']))];
        }

        $url = new \moodle_url('/local/aiforumassist/panel.php', ['courseid' => $course->id]);
        $text = implode("\n", $lines);
        $html = implode('', array_map(fn($line) => '<p>' . s($line) . '</p>', $lines));
        foreach ($lists as $title => $items) {
            $text .= "\n\n" . $title . "\n- " . implode("\n- ", $items);
            $html .= '<p>' . s($title) . '</p><ul><li>' . implode('</li><li>', array_map('s', $items)) . '</li></ul>';
        }
        $text .= "\n\n" . $str('summary_panel') . ': ' . $url->out(false);
        $html .= '<p>' . \html_writer::link($url, s($str('summary_panel'))) . '</p>';
        return [$subject, $text, $html];
    }
}
