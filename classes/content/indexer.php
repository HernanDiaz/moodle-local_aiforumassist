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

namespace local_aiforumassist\content;

use local_aiforumassist\extractor\docx_extractor;
use local_aiforumassist\extractor\ipynb_extractor;
use local_aiforumassist\extractor\odf_extractor;
use local_aiforumassist\extractor\pdf_extractor;
use local_aiforumassist\extractor\pptx_extractor;

/**
 * Builds the index of a course's materials: the text students can see, split into fragments.
 *
 * Indexed: the course summary, section summaries, every visible activity's name and description,
 * page content, book chapters, and the files of resources and folders (PDF, Word, PowerPoint,
 * OpenDocument, notebooks, text). Hidden activities and sections are left out, so an answer never
 * reveals something students cannot see.
 *
 * Each indexing also records, for the teacher, what it could read of every activity and file, and why not
 * when it could not: a PDF without text (scanned), a video, a file type it does not read, a link.
 *
 * @package    local_aiforumassist
 * @copyright  2026 Hernán Díaz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class indexer {
    /** Most characters read from a single file. */
    private const MAX_FILE_CHARS = 300000;

    /** What happened to an activity or file: it was read. */
    public const OK = 'ok';
    /** A file it reads, but with no text in it. */
    public const NO_TEXT = 'empty';
    /** A PDF without text: most likely scanned pages, which it cannot read. */
    public const SCANNED = 'scanned';
    /** A video, audio or image file. */
    public const MEDIA = 'media';
    /** A file type it does not read. */
    public const UNSUPPORTED = 'unsupported';
    /** A file it could not open. */
    public const ERROR = 'error';
    /** A link: its name and description are read, not the page it points to. */
    public const LINK = 'link';
    /** Hidden from students, so left out. */
    public const HIDDEN = 'hidden';

    /**
     * Rebuild the index of a course.
     *
     * @param int $courseid Course to index.
     * @return array{fragments: int, sources: int, skipped: string[]} What was indexed, and files that could not be read.
     */
    public static function index_course(int $courseid): array {
        global $DB;
        // Reading a course's PDFs takes a few hundred MB.
        \core_php_time_limit::raise(600);
        raise_memory_limit(MEMORY_EXTRA);
        $course = get_course($courseid);
        $sources = [];
        $report = [];

        $summary = content_to_text((string) $course->summary, $course->summaryformat);
        $sources[] = [0, format_string($course->fullname), $summary, null];

        $modinfo = get_fast_modinfo($course, -1);
        foreach ($modinfo->get_section_info_all() as $section) {
            if (!$section->visible) {
                continue;
            }
            $text = content_to_text((string) $section->summary, $section->summaryformat);
            if (trim($text) !== '') {
                $sources[] = [0, get_section_name($course, $section), $text, null];
            }
        }

        foreach ($modinfo->get_cms() as $cm) {
            if ($cm->deletioninprogress) {
                continue;
            }
            // Activities often share a name across sections ("Theory and activities"): the section tells them apart.
            $section = $modinfo->get_section_info_by_id($cm->section);
            $prefix = get_section_name($course, $section) . ' · ';
            if (!$cm->visible || !$section->visible) {
                $report[] = self::entry($cm, $prefix . $cm->get_formatted_name(), self::HIDDEN);
                continue;
            }
            foreach (self::module_sources($cm, $prefix, $report) as [$title, $text, $key]) {
                $sources[] = [(int) $cm->id, $prefix . $title, $text, $key];
            }
        }

        $now = time();
        $rows = [];
        $sourcecount = 0;
        foreach ($sources as [$cmid, $title, $text, $key]) {
            $fragments = chunker::split($text);
            if ($fragments) {
                $sourcecount++;
            }
            if ($key !== null) {
                $report[$key]->fragments += count($fragments);
            }
            foreach ($fragments as $i => $fragment) {
                $rows[] = (object) [
                    'courseid' => $courseid, 'cmid' => $cmid, 'title' => \core_text::substr($title, 0, 255),
                    'chunkno' => $i, 'content' => $fragment, 'timecreated' => $now,
                ];
            }
        }
        $skipped = [];
        foreach ($report as $entry) {
            $entry->courseid = $courseid;
            $entry->timeindexed = $now;
            if ($entry->status === self::OK && !$entry->fragments) {
                $entry->status = self::NO_TEXT;
            }
            if (!in_array($entry->status, [self::OK, self::LINK, self::HIDDEN], true)) {
                $skipped[] = $entry->title;
            }
        }

        $transaction = $DB->start_delegated_transaction();
        $DB->delete_records('local_aiforumassist_chunk', ['courseid' => $courseid]);
        $DB->insert_records('local_aiforumassist_chunk', $rows);
        $DB->delete_records('local_aiforumassist_source', ['courseid' => $courseid]);
        $DB->insert_records('local_aiforumassist_source', $report);
        $DB->set_field('local_aiforumassist_course', 'indexedtime', $now, ['courseid' => $courseid]);
        $transaction->allow_commit();

        return ['fragments' => count($rows), 'sources' => $sourcecount, 'skipped' => $skipped];
    }

    /**
     * What the last indexing read of each activity and file of a course, problems first.
     *
     * @param int $courseid The course.
     * @return \stdClass[] Rows of {local_aiforumassist_source}.
     */
    public static function report(int $courseid): array {
        global $DB;
        $rows = $DB->get_records('local_aiforumassist_source', ['courseid' => $courseid], 'id');
        $order = [self::SCANNED, self::ERROR, self::NO_TEXT, self::MEDIA, self::UNSUPPORTED, self::HIDDEN, self::LINK, self::OK];
        usort($rows, fn($a, $b) => [array_search($a->status, $order), $a->id] <=> [array_search($b->status, $order), $b->id]);
        return $rows;
    }

    /**
     * A line of the report.
     *
     * @param \cm_info $cm The activity.
     * @param string $title What it is.
     * @param string $status One of the status constants.
     * @return \stdClass
     */
    private static function entry(\cm_info $cm, string $title, string $status): \stdClass {
        return (object) [
            'cmid' => (int) $cm->id, 'title' => \core_text::substr($title, 0, 255), 'status' => $status, 'fragments' => 0,
        ];
    }

    /**
     * The texts of one activity: its description plus whatever content its type holds.
     *
     * @param \cm_info $cm The activity.
     * @param string $prefix Section name and separator, for the report.
     * @param \stdClass[] $report Receives a line for the activity and one for each of its files.
     * @return array[] [title, text, report key] triples.
     */
    private static function module_sources(\cm_info $cm, string $prefix, array &$report): array {
        global $DB;
        $name = $cm->get_formatted_name();
        $instance = $DB->get_record($cm->modname, ['id' => $cm->instance]);
        if (!$instance) {
            return [];
        }
        $key = count($report);
        $report[$key] = self::entry($cm, $prefix . $name, $cm->modname === 'url' ? self::LINK : self::OK);
        $sources = [];
        $intro = isset($instance->intro) ? content_to_text((string) $instance->intro, $instance->introformat ?? FORMAT_HTML) : '';
        // The activity name is part of the text, so a question naming it finds it even without a description.
        $sources[] = [$name, trim($name . "\n\n" . $intro), $key];

        $context = \context_module::instance($cm->id);
        switch ($cm->modname) {
            case 'page':
                $sources[] = [$name, content_to_text((string) $instance->content, $instance->contentformat), $key];
                break;
            case 'book':
                $chapters = $DB->get_records('book_chapters', ['bookid' => $instance->id, 'hidden' => 0], 'pagenum');
                foreach ($chapters as $chapter) {
                    $sources[] = [
                        $name . ' · ' . format_string($chapter->title),
                        content_to_text((string) $chapter->content, $chapter->contentformat),
                        $key,
                    ];
                }
                break;
            case 'resource':
            case 'folder':
                $files = get_file_storage()->get_area_files(
                    $context->id,
                    'mod_' . $cm->modname,
                    'content',
                    0,
                    'sortorder DESC, filepath, filename',
                    false
                );
                foreach ($files as $file) {
                    $title = $cm->modname === 'folder' || count($files) > 1 ? $name . ' · ' . $file->get_filename() : $name;
                    $filekey = count($report);
                    [$status, $text] = self::read_file($file);
                    $filename = $title === $name ? ' · ' . $file->get_filename() : '';
                    $report[$filekey] = self::entry($cm, $prefix . $title . $filename, $status);
                    if ($text !== null) {
                        $sources[] = [$title, $text, $filekey];
                    }
                }
                break;
        }
        return $sources;
    }

    /**
     * Plain text of a course file, or null when its format is not supported or it cannot be read.
     *
     * @param \stored_file $file A file of a resource or folder.
     * @return string|null
     */
    public static function file_text(\stored_file $file): ?string {
        return self::read_file($file)[1];
    }

    /**
     * What can be read of a course file, and its text.
     *
     * @param \stored_file $file A file of a resource or folder.
     * @return array{0: string, 1: string|null} Status constant, and the text when there is some.
     */
    private static function read_file(\stored_file $file): array {
        $extension = strtolower(pathinfo($file->get_filename(), PATHINFO_EXTENSION));
        try {
            $text = match ($extension) {
                'pdf' => pdf_extractor::extract_file($file),
                'docx' => docx_extractor::extract_file($file),
                'pptx' => pptx_extractor::extract_file($file),
                'odt', 'odp' => odf_extractor::extract_file($file),
                'ipynb' => ipynb_extractor::extract_file($file),
                'txt', 'md' => (string) $file->get_content(),
                'html', 'htm' => content_to_text((string) $file->get_content(), FORMAT_HTML),
                default => false,
            };
        } catch (\Throwable $e) {
            return [self::ERROR, null];
        }
        if ($text === false) {
            $media = preg_match('~^(video|audio|image)/~', (string) $file->get_mimetype());
            return [$media ? self::MEDIA : self::UNSUPPORTED, null];
        }
        if ($text === null) {
            return [self::ERROR, null];
        }
        if (trim($text) === '') {
            return [$extension === 'pdf' ? self::SCANNED : self::NO_TEXT, null];
        }
        if (!mb_check_encoding($text, 'UTF-8')) {
            $text = mb_convert_encoding($text, 'UTF-8', 'Windows-1252');
        }
        return [self::OK, \core_text::substr($text, 0, self::MAX_FILE_CHARS)];
    }
}
