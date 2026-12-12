# AI Forum Pro for Moodle

> **Beta (v0.6).** Try it in a test course before using it with students. It is free software, provided as is, without any warranty: see [Limitations and responsibility](#limitations-and-responsibility).

AI Forum Pro (formerly AI Forum Assistant) helps teachers look after their course forums with Moodle's AI subsystem:

- **Answers to students' questions.** When a student asks something in a forum, the AI prepares an answer from the course's own materials, dates and the teacher's notes, and links to where it comes from. For each forum the teacher chooses: review each answer and publish it with one click, in their own name, or let Tiko post the answer straight away. If the answer is not in the materials, or the student asks for the solution to a graded task, it does not answer and tells the teacher instead.
- **Weekly reminders.** Upcoming due dates and closing dates, taken from the course calendar, in a short friendly post. The dates and links are written by the plugin, not by the AI, so they cannot be wrong.

Posts the assistant publishes on its own (answers in forums where it answers by itself, automatic reminders) are signed by **Tiko (AI assistant)**, with a note saying it is an AI, so students always know when they are reading an AI (EU AI Act, article 50). The AI's text in those posts is also marked for machines (article 50(2)): it is wrapped in an element with the class `local-aiforumassist-ai-generated`, and the post gets the tag *ai-generated* when the site uses tags. A link to an earlier discussion is not AI text and is not marked; answers a teacher reviews and publishes are not marked either. The site can give the assistant another name and picture; the "(AI assistant)" after its name and the note stay.

In the forums where the assistant is on, students see a notice at the top: an AI assistant reads the posts, the posts of each discussion are sent to the site's AI service, teachers see everything it writes, and (when the site removes them) students' names are removed first. The notice is shown in full the first time a student opens one of the course's forums; after that it is one line with a link to a page that explains it all.

It needs [AI Course Index](https://github.com/HernanDiaz/moodle-local_aicourseindex), the free base it shares with the other AI course plugins: it reads the course materials, keeps the teacher's notes, the assistant's user and the log of AI calls, and removes students' names before anything is sent to the AI. Moodle asks for it when you install AI Forum Pro.

From the author of [AI Grader Pro](https://github.com/HernanDiaz/moodle-local_aigrader).

## How it works

1. A teacher turns the assistant on in a course (*More > AI Forum Pro > Settings*) and chooses, for each forum, whether the assistant is off, prepares answers for the teacher to review, or answers by itself.
2. AI Course Index indexes what students can see in the course: section summaries, activity descriptions, pages, books, and the files of resources and folders (PDF, Word, PowerPoint, OpenDocument, notebooks, text). Hidden activities are left out. The index is refreshed when activities change and every night. The panel lists what it could read of each activity and file, with the problems first: scanned PDFs without text, empty files, videos and other files it cannot read, and links (it reads their name and description, not the page they point to).
3. When a student posts a question, the assistant waits (two hours by default, so classmates or the teacher can answer first; any time from 0 seconds to a week). A new discussion always goes to the AI, which says whether it is a question: many are written without a question mark or a question word ("No me funciona el enlace del tema 4"). A reply inside a discussion goes to the AI only when it looks like a question or a request for help (a question mark; a request or a problem such as "I need", "I can't", "no entiendo", "no me funciona"; or a sentence that opens with a question word, in English and Spanish), so a "thanks" or an "ok" costs no AI call. Posts by the teaching staff are never answered: teachers, non-editing teachers and managers by default, or any role with the capability *local/aiforumassist:teachingstaff*. If nobody from the teaching staff has replied by then, it searches the index, sends the question with the best fragments, the course dates and the teacher's notes to the AI, and stores the answer. The search compares the first letters of each word, so other forms of a word match ("prácticas" finds "práctica"), and leaves out the words of the asking itself ("explain it in simple words"). Very long posts, such as pasted code or error traces, are shortened, keeping their beginning and their end. When the materials answer only part of a question, the answer says which part they do not cover. A post about a personal difficulty (stress, health, thinking of leaving the course) goes to the teacher; the draft only says that a teacher should answer it, not why. The answer is prepared in a background task, so it comes when Moodle's cron next runs after the waiting time. It is written in the course's language (the language forced in the course settings, or the site's), even when the question is in another language: the whole class reads the forum, and the materials are in that language. The search is by words, so a question in another language than the materials may not find them; then it goes to the teacher.
4. In forums where the teacher reviews the answers, the teacher gets a notification, opens the draft, edits it if needed, and publishes it or discards it. Everything waits in the assistant's panel in the course. When the teacher answers a question the assistant could not, the review page offers to add the question and the answer to the teacher's notes (with students' names removed), so the assistant can answer it next time.
5. In forums where Tiko answers by itself, it replies at once, with a fixed note saying the answer was written by an AI, and the teacher gets a notification with a link to the post (or a weekly summary, if the teacher prefers), which they can edit or delete like any other. Tiko does not post in discussions where a teacher has already replied: there the answer waits for the teacher as a draft.

Students can steer the assistant:

- **@Tiko** in a post asks for an answer without waiting, even in a reply or when the post does not look like a question.
- **#noIA** (or #noAI, #sinIA, also with a hyphen or a space: #no IA) keeps the assistant out of that discussion, until someone writes @Tiko.
- Under each answer Tiko posts, the student who asked can say **it helped**, or that they **would rather a teacher answered**. Then the teachers are told at once, the request waits in the panel until a teacher replies, and Tiko does not post in that discussion any more.

When a question was already answered in an earlier discussion of the course (by a teacher, or by Tiko without anyone asking for a teacher), the assistant links to that discussion instead of answering again, without an AI call. Only a question with the same words counts (leaving out greetings and common words, but not question words or "not", so "when is the exam" and "where is the exam" are different questions), and with the same numbers ("lab 2" and "lab 3" are different too). The student can write @Tiko if theirs is a different question.

Teachers can **try the assistant** (*Try Tiko* in the panel): they ask a question as a student would and see the answer and the fragments it read, without posting anything.

Student names, email addresses, usernames and ID numbers are replaced with `[STUDENT]` before anything is sent to the AI (site setting, on by default). Every AI call is logged; the text sent and the AI's response are removed from the log after 30 days by a nightly task (setting *Keep the text sent to the AI* of AI Course Index; 0 keeps them), and the rest of the entry stays.

## Settings

Site administration > Plugins > Local plugins > AI Forum Pro:

- On/off switch for the site, and the courses or categories where it is available.
- Most AI calls per course and day (50 by default).
- Always add "Prepared with the help of AI" to published answers.
- An extra instruction for every answer (for example, your institution's tone).

Site administration > Plugins > Local plugins > AI Course Index, shared with the other AI course plugins:

- Keep students' names away from the AI.
- How long the log keeps the text sent to the AI (30 days by default).
- The assistant's name and picture (Tiko and the fox by default).

In each course:

- The forums, each one off, *I review the answers* or *Tiko answers by itself*.
- The waiting time.
- How much to explain ("guide" points to the materials, "explain" gives longer explanations; graded work is never solved).
- **Notes for Tiko**: what students ask that is not in the materials (how the exam works, office hours, common mistakes). Students do not see them, but they go to the AI service with each question, so they should not hold personal data.
- **Notifications**: one for each answer Tiko posts, or a summary every Monday with what it answered, what students said of it, what is waiting for the teacher and what students asked about most. Questions waiting for the teacher and students asking for a teacher are always notified at once.
- The weekly reminder (day, hour, forum, how many days ahead, draft for the teacher or posted by the assistant).

A course's settings, notes (with AI Course Index) and forums travel with it in backups, course copies and restores into a new course (or with "Overwrite course configuration"); the materials are indexed again after the restore. Drafts and the log stay with the original course. Importing activities into an existing course keeps that course's settings.

Uninstalling the plugin deletes its tables. The assistant's user belongs to AI Course Index and is deleted when that one is uninstalled; posts it wrote stay in the forums.

### Upgrading from v0.5 (AI Forum Assistant)

Install AI Course Index together with this version. Moodle installs it first; then this plugin's upgrade moves the index of the materials, the teacher's notes, the log and the assistant's settings and picture to it, and the assistant keeps its user, so its posts keep their author. Back up the site's database before upgrading, as with any plugin upgrade.

### Privacy policy

If you publish a privacy policy, add something like: *"In some course forums, an AI assistant reads students' posts and prepares answers from the course materials. The posts of each discussion are sent to [your AI provider], [with students' names removed], and what is sent is kept in the site's log for [30 days]. Teachers see everything the assistant writes."*

## Limitations and responsibility

- **The AI can be wrong.** By default a teacher reviews each answer before students see it. A teacher who lets Tiko answer by itself in a forum chooses to publish AI answers without review, and should read them; under each one, the student can ask for a teacher.
- **It is not meant to grade or assess students**, and should not be used for that. It answers questions about the course and writes reminders.
- **It is not a channel for personal or urgent matters.** It passes posts about a personal difficulty to the teacher when it recognises them, but it can miss some. Tell students where to go for wellbeing, health or emergencies.
- **Your site is responsible for the data.** The plugin runs on your site and sends posts to the AI provider your site configures; the plugin's author receives no data. Your institution decides what is sent and is responsible for it under data protection law: choose a provider whose terms suit you (where it keeps the data, whether it trains on it, the minimum age of its users), tell students (the forum notice helps; see *Privacy policy* above) and keep the log only as long as you need it.
- **No warranty.** It is free software under the GNU GPL v3 or later, provided "as is", without any warranty, to the extent permitted by law (sections 15 and 16 of the licence). Questions and bug reports are welcome in [GitHub issues](https://github.com/HernanDiaz/moodle-local_aiforumassist/issues), answered when the author can.

## Requirements

- Moodle 4.5 or later (it uses the AI subsystem introduced in 4.5).
- [AI Course Index](https://github.com/HernanDiaz/moodle-local_aicourseindex) v0.6 or later.
- An AI provider configured in Site administration > AI > AI providers, with the "Generate text" action enabled.

## Design

The design of the first versions (in Spanish) is in [docs/diseno-v0.md](docs/diseno-v0.md).

## Tests

34 PHPUnit tests: question detection; the whole answer pipeline with a stub AI provider (drafts, answers posted by the assistant, graded tasks, questions outside the materials, rate limits, the daily limit); forum modes; @mentions and #noIA; feedback and asking for a teacher; repeated questions; the language of the answer; the teacher's notes; trying the assistant; the weekly summary; the waiting time; reindexing when materials change; publishing and discarding; reminders; the assistant's name and picture in the forum; the forum notice; the marking of AI text; non-editing teachers; backup and restore; and the privacy provider. The index, the log and the assistant's user are tested in AI Course Index.

## License

GPL-3.0-or-later. Free, with no paid version.
