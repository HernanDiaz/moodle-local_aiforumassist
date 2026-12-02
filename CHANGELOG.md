# Changelog

All notable changes to `local_aiforumassist` (AI Forum Assistant) are documented
here. The format follows [Keep a Changelog](https://keepachangelog.com/),
versions follow Moodle's `YYYYMMDDXX` plugin-version convention with a
parallel semantic-style release name.

## [v0.3.0-alpha] — 2026-12-02

### Added

- **The assistant's name and picture are site settings** (Site
  administration > Plugins > Local plugins > AI Forum Assistant > The
  assistant). Tiko and the fox stay as the defaults. The name is used as
  the assistant's first name and in its notes, its profile, the prompt,
  the panel and the notifications; its last name is always "(AI
  assistant)" and its posts always say it is an AI.
- **Notice for students.** In forums where the assistant answers, an
  information notice at the top of the page says that an AI assistant
  reads the posts, that questions and their discussion are sent to the
  site's AI service, that teachers see everything it writes and, when
  the site removes them, that students' names are removed first.
- **Non-editing teachers are teaching staff.** New capability
  `local/aiforumassist:teachingstaff` (teachers, non-editing teachers and
  managers by default): the assistant does not answer their posts and
  stays out of the discussions they reply to.
- **Backup and restore.** A course's settings and active forums travel
  with backups, course copies and restores into a new course, with the
  new forum ids; the materials are indexed again afterwards.
- **Uninstall** deletes the assistant's user.
- 28 PHPUnit tests.

### Changed

- **Better question detection.** Requests without a question mark or a
  question word count ("necesito el enlace...", "I can't find..."), and
  question words count only when they open a sentence or a clause, after
  any greeting, so "creo que ya lo entiendo" is no longer a question. The
  "Re: ..." subject of a reply is ignored.
- The assistant posts as itself through Moodle's cron user switch
  (`\core\cron::setup_user()`), and only from background tasks.
- Help texts say "the AI assistant" instead of "Tiko".

## [v0.2.0-alpha] — 2026-11-28

### Added

- **Teacher review is optional.** A new course setting, "Review answers
  before they are posted", on by default. With it off, Tiko posts the
  answer in the forum straight away, with a fixed note saying it was
  written by an AI, and the teachers get a notification with a link to
  the post (new message provider "Answers Tiko posted in the forums by
  itself"). Questions the materials do not answer, requests for the
  solution of graded work and AI failures still go to the teacher, and
  Tiko does not post in discussions where a teacher has already replied:
  there the answer waits for the teacher as a draft. Answers posted by
  Tiko appear in the panel as "Posted by Tiko", with a link to the post,
  and in the audit log as `autopost`.

### Changed

- **The waiting time is in seconds.** Teachers choose any time from 0
  seconds to a week (Moodle's duration field) instead of a fixed list.
  Existing settings are converted on upgrade (field `waitminutes`
  becomes `waitseconds`).
- The prompt tells the AI whether the teacher will review its answer or
  Tiko will post it, and Tiko's earlier replies in a discussion are
  marked as its own.
- Tiko's profile says it answers questions too.
- 23 PHPUnit tests.

## [v0.1.0-alpha] — 2026-10-08

First working version.

### Added

- **Index of the course materials.** What students can see (section
  summaries, activity descriptions, pages, books, and PDF, Word,
  PowerPoint, OpenDocument, notebook and text files of resources and
  folders) split into fragments and searched with BM25, without
  embeddings. Refreshed in the background when activities change and
  every night; teachers can also refresh it from the panel.
- **Drafted answers to students' questions.** After a waiting time
  (two hours by default), if no teacher has replied, the AI answers
  from the best fragments and the course's activities and calendar
  deadlines, with links to the sources. The draft waits for the
  teacher, who publishes it in their own name, optionally with
  "Prepared with the help of AI", or discards it.
- **Questions handed to the teacher.** Requests for the solution of a
  graded task, questions the materials do not answer, AI failures and
  questions over the daily limit become a notice for the teacher
  instead of a draft. Rate limits and server errors are retried later.
- **Weekly reminders** of the coming deadlines, built from the course
  calendar; the AI only writes the opening line. As a draft for the
  teacher, or posted automatically by Tiko with a note saying it is
  an AI.
- **Tiko**, the assistant's user (cannot log in), with its own picture.
- Teacher panel, course settings and review page; notifications to
  the teachers when something is waiting.
- Site settings: on/off, availability by category or course, names
  kept away from the AI, daily limit per course, forced AI note, extra
  instruction.
- Audit log of every AI call and every teacher decision.
- Privacy provider (GDPR): export and deletion of students' questions
  and teachers' decisions; deleting a student also clears the text of
  the AI calls made for their questions.
- English and Spanish strings.
- 21 PHPUnit tests with a stub AI provider.
