# Changelog

All notable changes to `local_aiforumassist` (AI Forum Pro, called AI Forum
Assistant until v0.5) are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/), versions follow Moodle's
`YYYYMMDDXX` plugin-version convention with a parallel semantic-style release
name.

## [v0.6.0-beta] — 2026-12-12

The plugin is now **AI Forum Pro**, and what it shares with the coming AI
course plugins moves to a new plugin it needs, **AI Course Index**
(`local_aicourseindex`). Nothing changes for teachers and students.

### Changed

- New name: AI Forum Pro. The component stays `local_aiforumassist`, so
  upgrading keeps everything.
- Moved to AI Course Index: the index of the course materials (and the report
  of what it could read), the teacher's notes, the log of AI calls and its
  retention, the removal of students' names, and the assistant's user, name
  and picture. Their site settings are now under *Local plugins > AI Course
  Index*; the AI Forum Pro settings page links to them.
- AI Forum Pro tells AI Course Index which courses need their index (those
  where the assistant answers questions) through the hook
  `\local_aicourseindex\hook\courses_in_use`.
- Course backups: the notes travel with AI Course Index. Backups made with
  v0.5 still bring their notes back.
- Uninstalling AI Forum Pro no longer deletes the assistant's user: it belongs
  to AI Course Index.

### Upgrade

- Install AI Course Index with this version (Moodle asks for it). It is
  installed first and takes over the assistant's user, so its posts keep
  their author; then this upgrade copies the index, the notes, the log and the
  assistant's settings and picture to it and drops them here.

## [v0.5.0-beta] — 2026-12-12

First beta.

### Added

- **Limitations and responsibility.** A new section of the README, and a
  short text at the top of the site settings, say what the plugin is and
  is not: the AI can be wrong; it is provided as is, without any warranty
  (GNU GPL v3 or later); it runs on the site and sends posts to the site's
  AI provider, so the institution is responsible for that data; it is not
  meant to grade or assess students, nor a channel for personal or urgent
  matters.

### Changed

- Maturity: beta.
- *Try Tiko*: some space above "What Tiko would answer", which sat right under
  the form.

## [v0.4.5-alpha] — 2026-12-12

From a review of what the plugin does with personal data, and of the EU AI
Act's transparency rules.

### Added

- **The log forgets the texts.** The text sent to the AI (students' posts,
  with names replaced) and the AI's response are removed from the log
  after 30 days by a nightly task; the course, action, draft, tokens and
  date stay, so the daily limit and the history still work. New site
  setting *Keep the text sent to the AI* (0 keeps them).
- **AI text marked for machines** (AI Act, article 50(2)). In what Tiko
  posts by itself (answers and reminders), the AI's text is wrapped in an
  element with the class `local-aiforumassist-ai-generated` (Moodle keeps
  classes when it cleans a post, not data attributes), and the post gets
  the tag *ai-generated* when the site uses tags. A link to an earlier
  discussion is not AI text and is not marked. Answers a teacher reviews
  and publishes are not marked, as before.

### Changed

- **The notice says what is sent.** Since v0.4.4 every new discussion
  goes to the AI, not only questions, so the forum notice and the page
  that explains it say "the posts of each discussion are sent to the AI
  service" instead of "questions and their discussion".
- **No label about a student's personal difficulty.** A post about
  stress, health or leaving the course still goes to the teacher, but the
  draft's reason is now the neutral "Better answered by a teacher"
  (`for_teacher`), and so is the AI's field, so nothing stored says why.
  Drafts with the old reason `personal` are converted on upgrade.
- The privacy metadata lists the AI's response kept in the log.
- 42 PHPUnit tests.

## [v0.4.4-alpha] — 2026-12-12

From a battery of realistic test posts, without and with the AI (all made up).

### Changed

- **New discussions always go to the AI**, which says whether they are a
  question. The question detector missed many real ways of asking without
  a question mark ("No me funciona el enlace del tema 4", "Quería saber
  si el examen es online", "q es una función de activación", "I can't
  open the notebook"), and those students got no answer. The detector now
  only filters replies inside a discussion ("thanks", "ok"), and knows
  more phrasings: problems ("no puedo", "no me funciona", "estoy
  atascado", "it's broken"), "quería saber/preguntar", chat spelling
  ("q", "xq", "pq"), stretched letters ("ayudaaa") and linking words
  before a question word ("vale, y qué pasa si..."). «Try Tiko» no longer
  warns that a post would not be taken for a question.
- **Repeated questions must have the same words.** The check took
  different questions for repeats: "when" and "where", "se puede" and
  "no se puede", "the code of the lab" and "the report of the lab". Now
  question words and negations count, and only a question with the same
  words and numbers is pointed to an earlier discussion; any other gets
  its own answer.
- **Search finds the topic, not the asking.** Words of the asking itself
  ("explain in simple words", "explícame", "cómo funciona") outweighed
  the topic: "Can you explain what backpropagation is in simple words?"
  got fragments about attention and GANs, and went to the teacher as not
  in the materials. They are now left out, and words are compared by
  their first six letters, so "prácticas" finds "práctica" and
  "electrocuta" finds "eléctrico". The weekly summary still shows whole
  words.
- **Partial answers.** When the materials answer only part of a question
  ("what is dropout and how do I do it in JAX?"), the AI answers that
  part and says the rest is not in the materials, instead of passing the
  whole question to the teacher.
- A question that asks for the assistant's opinion, or about something
  outside the course, is no longer taken for "not a question" (which told
  nobody); it goes to the teacher. A post about a personal difficulty
  (stress, health, thinking of leaving the course) goes to the teacher
  too, with its own reason ("the student tells of a personal
  difficulty"), and is not offered for Tiko's notes.

### Fixed

- **Long posts failed.** A question with pasted code and an error trace
  made a prompt too large for the provider (Groq answered 413), and went
  to the teacher as an AI error. Each post is now shortened in the prompt
  (keeping its beginning and its end), and the excerpts get the room the
  discussion leaves.
- "#no IA" and "#sin IA" with a space are understood.
- Errors that say the service is unavailable or overloaded are retried
  later, like rate limits.
- 41 PHPUnit tests.

## [v0.4.3-alpha] — 2026-12-11

### Changed

- **Answers are written in the course's language again**, even when the
  question is in another language (this undoes the change of v0.4.0):
  the whole class reads the answer in the forum, the materials it cites
  are in that language, and students choose the course's language when
  they enrol. The sources line, the AI note and the feedback links follow
  it too. The AI no longer returns a `language` field.
- 39 PHPUnit tests.

## [v0.4.2-alpha] — 2026-12-11

### Fixed

- **Answers in the language of the question, with other models.** On a
  site whose provider is `openai/gpt-oss-120b` (Groq), a question in
  English in a Spanish course got its answer in Spanish: the output
  example in the prompt said `"language": "es"`. The AI now gives the
  language of the post first, before the answer, and the example no
  longer names a language.

## [v0.4.1-alpha] — 2026-12-11

Fixes from an end-to-end test of v0.4 on a test site, with a real AI
provider, a teacher and three students.

### Fixed

- **"Index now" stopped on Moodle's redirect page** on sites that display
  debugging, when a course had a broken PDF: the PDF extractor called
  `debugging()` for broken and oversized PDFs. It no longer does; the
  index report shows them as unreadable.
- **The text the plugin adds to an answer follows the answer's
  language.** An answer in English in a Spanish course came with "Más
  información en:", the AI note and the feedback links in Spanish. The
  AI now says which language it wrote in, and the sources line, the note
  and the links use it when the site has that language pack (the
  course's language otherwise).
- **Weekly summary:** the dates are written in the teacher's language
  ("4 de diciembre", not "4 de December"), and the assistant's name
  (from @Tiko) and #noIA no longer count among the words that came up
  most.
- **AI errors on Moodle 5.1+:** when a provider gives an error's name
  but no message, the name is shown (Moodle 5.1 added it to the
  response).

### Changed

- **Drafts the assistant did not post** in a forum where it answers by
  itself, because a teacher had already replied in the discussion, now
  say so in the panel (reason `teacher_replied`).
- **Index report:** a resource or folder whose files are listed no
  longer has a row of its own, and the counts read "fragment(s)" and
  "link(s)".
- **About page:** under the list of forums it says "In those forums...",
  and when the assistant is not on in the course it only says that.
- **Question detection** also recognises requests such as "pásame",
  "porfa", "alguien tiene", "send me" and "anyone have".
- 40 PHPUnit tests.

## [v0.4.0-alpha] — 2026-12-11

### Added

- **Try the assistant.** A new page, *Try Tiko*, linked from the panel:
  the teacher asks a question as a student would and sees the answer,
  the materials it links to and the fragments it read. Nothing is posted
  or stored as a draft; the AI call is logged as `preview` with the
  teacher's id and does not count for the daily limit.
- **What the assistant could read.** Each indexing records what it got
  from every activity and file: read (with the number of fragments),
  empty, scanned PDF without text, video or other media, unsupported
  file, unreadable, link (name and description only) or hidden. The
  panel shows the list folded, with the problems first. New table
  `local_aiforumassist_source`.
- **Notes for Tiko.** A course setting for what students ask that is
  not in the materials (up to 10,000 characters). They go to the AI as a
  "teacher's notes" section of the prompt. When a teacher publishes an
  answer to a question the assistant could not answer, the review page
  offers to add the question and answer to the notes, with students'
  names removed.
- **Feedback under the answers.** Below each answer Tiko posts, the
  student who asked can say it helped or that they would rather a
  teacher answered (a confirmation page, then a POST with sesskey).
  Asking for a teacher notifies the teachers at once with a link to the
  answer, puts the request in the panel until a teacher replies, and
  keeps Tiko out of that discussion. The panel and the privacy export
  show the feedback.
- **@Tiko and #noIA.** A post that mentions the assistant by its name
  (any case or accents; the whole name, without spaces, or its first
  word) is answered without waiting and even when it does not look like
  a question. `#noIA`, `#noAI` or `#sinIA` keeps the assistant out of the
  discussion until someone mentions it.
- **Repeated questions.** A new discussion that asks what an earlier one
  in the course's forums already answered (by a teacher, or by Tiko with
  no request for a teacher) gets a link to it instead of a new answer,
  without an AI call. The match needs most of the words and the same
  numbers ("lab 2" is not "lab 3"); the student can mention Tiko if the
  question is different.
- **Weekly summary.** A course setting to replace the notification for
  each answer Tiko posts with a summary every Monday at 07:00: answers
  posted and drafted, questions left for the teacher, feedback, what is
  waiting now, the materials cited most and the words that came up most.
  New scheduled task `send_summaries` and message provider `summary`.
- **About page.** `about.php` explains the assistant to students: the
  forums where it is on, what is sent to the AI, @Tiko, #noIA and the
  feedback links.
- 39 PHPUnit tests.

### Changed

- **Mode per forum.** The course's "Review answers before they are
  posted" checkbox is replaced by a choice for each forum: off, the
  teacher reviews the answers, or Tiko answers by itself. The upgrade
  keeps what each course had.
- **Lighter notice.** The full notice is shown the first time a user
  opens one of a course's forums where the assistant is on, and now
  tells students about @Tiko and #noIA; after that it is one line with a
  link to the about page. The courses already seen are kept in the user
  preference `local_aiforumassist_noticeseen` (exported by the privacy
  provider).
- **Answers in the language of the question.** The prompt asks for the
  language of the student's post, with the course's language only as the
  fallback.
- Scanned PDFs are told apart from PDFs that could not be read.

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
