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

use local_aicourseindex\assistant;

/**
 * The AI assistant (Tiko by default) in the forums: the user that signs automatic posts, and how students call it
 * ("@Tiko") or keep it away ("#noIA").
 *
 * The user, its name and its picture belong to AI Course Index, shared with the other AI course plugins. Its
 * posts carry a note saying it is an AI (AI Act, article 50).
 *
 * @package    local_aiforumassist
 * @copyright  2026 Hernán Díaz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class tiko {
    /**
     * The assistant's name, from the site settings of AI Course Index.
     *
     * @return string
     */
    public static function name(): string {
        return assistant::name();
    }

    /**
     * Id of the assistant's user, created when it does not exist.
     *
     * @return int
     */
    public static function user_id(): int {
        return assistant::user_id();
    }

    /**
     * Whether a post calls the assistant by its name: "@Tiko", without case or accents. A name of several words
     * can be written whole, with or without spaces, or by its first word.
     *
     * @param string $text Subject and message of the post (HTML or plain text).
     * @return bool
     */
    public static function is_mentioned(string $text): bool {
        $plain = self::fold(html_to_text($text, 0, false));
        $words = preg_split('/\s+/u', self::fold(self::name()), -1, PREG_SPLIT_NO_EMPTY);
        if (!$words) {
            return false;
        }
        $forms = array_unique([implode(' ', $words), implode('', $words), $words[0]]);
        foreach ($forms as $form) {
            if (preg_match('/(?<![\p{L}\p{N}_@])@' . preg_quote($form, '/') . '(?![\p{L}\p{N}_])/u', $plain)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Whether a post asks the assistant not to answer: "#noIA", "#noAI" or "#sinIA", without case, also written
     * "#no-IA" or "#no IA".
     *
     * @param string $text Subject and message of the post (HTML or plain text).
     * @return bool
     */
    public static function is_declined(string $text): bool {
        $pattern = '/(?<![\p{L}\p{N}_])#(?:no|sin)[-_ ]?(?:ia|ai)(?![\p{L}\p{N}_])/iu';
        return preg_match($pattern, html_to_text($text, 0, false)) === 1;
    }

    /**
     * Lower case without accents, for comparing names.
     *
     * @param string $text Text.
     * @return string
     */
    private static function fold(string $text): string {
        return \core_text::specialtoascii(\core_text::strtolower($text));
    }
}
