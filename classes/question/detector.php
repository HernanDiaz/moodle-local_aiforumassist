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

namespace local_aiforumassist\question;

/**
 * Cheap filter before calling the AI for a reply inside a discussion: does it look like a question or a request
 * for help, or is it a "thanks" or "ok"? (The first post of a discussion always goes to the AI, which says
 * whether it is a question: in a forum for questions it nearly always is, and many are written without a
 * question mark or a question word.)
 *
 * Generous on purpose: a false positive costs one AI call (which then says it is not a question);
 * a false negative leaves a student without an answer. A post passes when it has a question mark, a phrase
 * that asks for something or tells of a problem anywhere ("no entiendo", "no me funciona", "I can't"...), or a
 * sentence or clause that opens with a question word, after any greeting or linking word ("Hola profe, cómo
 * se...", "Vale, y qué pasa si..."). Question words in the middle of a sentence ("creo que ya lo entiendo") do
 * not count: in Spanish they are in almost every sentence. Letters stretched for emphasis ("ayudaaa") count once.
 * The "Re: ..." subject of a reply is ignored, because it repeats the subject of the discussion.
 *
 * @package    local_aiforumassist
 * @copyright  2026 Hernán Díaz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class detector {
    /** Phrases that ask for something wherever they are (without accents, lower case). */
    private const SIGNALS = [
        'alguien sabe', 'sabe alguien', 'sabeis', 'sabria', 'sabriais', 'duda', 'dudas', 'pregunta', 'preguntar',
        'preguntaros', 'preguntarte', 'queria saber', 'no entiendo', 'no lo entiendo', 'no me queda claro',
        'no tengo claro', 'no lo pillo', 'no pillo', 'no se', 'ayuda', 'ayudar', 'se puede', 'hay que', 'tengo que',
        'debo', 'podria', 'podrias', 'podeis', 'puedes', 'explicame', 'explicadme', 'me explica', 'me explicas',
        'me explicais', 'aclarame', 'aclaradme', 'agradeceria', 'error', 'falla', 'fallo', 'problema',
        'problemas', 'no funciona', 'no me funciona', 'no va', 'no me va', 'no abre', 'no me abre', 'no compila',
        'no me compila', 'no carga', 'no me carga', 'no puedo', 'no consigo', 'no logro', 'atascado', 'atascada',
        'bloqueado', 'bloqueada', 'roto', 'rota', 'cuelga', 'me he perdido', 'estoy perdido', 'estoy perdida',
        'necesito', 'necesitaria', 'quisiera', 'me gustaria', 'busco', 'no encuentro', 'no veo', 'me sale',
        'no me sale', 'no me deja', 'no aparece', 'no se abre', 'falta', 'faltan', 'por favor', 'porfa', 'pasame',
        'pasadme', 'me pasas', 'me pasais', 'mandame', 'enviame', 'alguien tiene', 'xq', 'pq', 'porq',
        'question', 'anyone know', 'not sure', 'not clear', 'unclear', 'confused', 'help', "doesn't work",
        'does not work', "don't understand", 'do not understand', "don't get", 'stuck', 'struggling', 'i need',
        'looking for', "can't", 'cannot', "won't", 'unable', 'could you', 'can you', 'please', 'wondering', 'send me',
        'anyone have', 'any idea', 'no idea', 'problem', 'problems', 'issue', 'issues', 'trouble', 'broken', 'crash',
        'crashes', 'crashing',
    ];

    /** Question words: they count when they open a sentence or a clause. */
    private const OPENERS = [
        'que', 'q', 'k', 'como', 'cuando', 'donde', 'cual', 'cuales', 'cuanto', 'cuanta', 'cuantos', 'cuantas', 'quien',
        'quienes', 'por que', 'para que', 'para cuando', 'hasta cuando', 'a que', 'en que', 'de que', 'no me',
        'what', 'how', 'when', 'where', 'which', 'who', 'why', 'is', 'are', 'do', 'does', 'did', 'can', 'could',
        'should', 'would', 'will',
    ];

    /** Words that may come before the question itself: greetings, forms of address and linking words. */
    private const GREETINGS = [
        'hola', 'buenas', 'buenos', 'dias', 'tardes', 'noches', 'profe', 'profesor', 'profesora', 'a', 'todos', 'todas',
        'chicos', 'companeros', 'una', 'otra', 'y', 'e', 'pero', 'entonces', 'vale', 'ok', 'oye', 'perdon',
        'hi', 'hello', 'hey', 'dear', 'teacher', 'everyone', 'all', 'good', 'morning', 'afternoon', 'evening', 'quick',
        'and', 'but', 'so', 'then', 'sorry',
    ];

    /**
     * Whether a post looks like a question.
     *
     * @param string $subject Post subject.
     * @param string $message Post message (HTML or text).
     * @return bool
     */
    public static function is_question(string $subject, string $message): bool {
        // A reply's "Re: ..." subject repeats the discussion's, so it says nothing about the reply.
        $subject = preg_match('/^\s*re\s*:/i', $subject) ? '' : $subject;
        $text = $subject . "\n" . content_to_text($message, FORMAT_HTML);
        if (str_contains($text, '?') || str_contains($text, '¿')) {
            return true;
        }
        $text = \core_text::specialtoascii(\core_text::strtolower($text));
        $text = preg_replace('/([a-z])\1{2,}/', '$1', $text);
        $plain = ' ' . self::words($text) . ' ';
        foreach (self::SIGNALS as $signal) {
            if (str_contains($plain, ' ' . $signal . ' ')) {
                return true;
            }
        }
        foreach (preg_split('/[.!;:,()\r\n]+/', $text) as $clause) {
            $words = array_values(array_filter(explode(' ', self::words($clause)), 'strlen'));
            while ($words && in_array($words[0], self::GREETINGS, true)) {
                array_shift($words);
            }
            $start = ' ' . implode(' ', $words) . ' ';
            foreach (self::OPENERS as $opener) {
                if (str_starts_with($start, ' ' . $opener . ' ')) {
                    return true;
                }
            }
        }
        return false;
    }

    /**
     * A text as lower-case words separated by single spaces, without punctuation (apostrophes are kept).
     *
     * @param string $text Lower-case text without accents.
     * @return string
     */
    private static function words(string $text): string {
        return trim(preg_replace('/[^a-z0-9\']+/', ' ', $text));
    }
}
