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

/**
 * English strings for AI Forum Assistant.
 *
 * @package    local_aiforumassist
 * @copyright  2026 Hernán Díaz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['about_feedback'] = 'Under each answer {$a} posts, the student who asked can say whether it helped, or that they would rather a teacher answered. If they ask for a teacher, the teachers are told and {$a} does not post in that discussion any more.';
$string['about_forums'] = '{$a}, an AI assistant, answers questions in these forums of the course:';
$string['about_how'] = 'In those forums, {$a} reads the posts and prepares answers to questions from the course materials. To do so, the posts of each discussion are sent to the AI service this site uses, and teachers see everything it writes.';
$string['about_mistakes'] = 'What {$a} writes can contain mistakes. Your teachers see all of it, and they have the last word.';
$string['about_noforums'] = '{$a}, the AI assistant, does not answer questions in this course at the moment.';
$string['about_title'] = 'About {$a}, the AI assistant';
$string['aiforumassist:manage'] = 'Configure AI Forum Assistant in a course and review what it prepares';
$string['aiforumassist:teachingstaff'] = 'Count as teaching staff for AI Forum Assistant: it does not answer their posts, and it leaves the discussions they reply to for them';
$string['ainote'] = 'Prepared with the help of AI.';
$string['answer_sources'] = 'More in:';
$string['draft_addedtonotes'] = 'Your answer was added to the notes for {$a}.';
$string['draft_addtonotes'] = 'Add my answer to the notes for {$a}';
$string['draft_addtonotes_help'] = 'The question and your answer are added to the notes for {$a}, without the student\'s name, so it can answer the same question next time. You can edit the notes in the settings.';
$string['draft_alreadydecided'] = 'This was already published or discarded.';
$string['draft_askedby'] = 'Asked by {$a->name}, {$a->time}';
$string['draft_discard'] = 'Discard';
$string['draft_discarded'] = 'Discarded.';
$string['draft_intro_answer'] = 'Check the answer and its sources before publishing: it will be published in your name.';
$string['draft_intro_duplicate'] = 'This question looks like one already answered in another discussion. The draft points the student to it: check that it is the same question before publishing.';
$string['draft_intro_reminder'] = 'The dates and links come from the course calendar. It will be published in your name.';
$string['draft_message'] = 'Message';
$string['draft_notesfull'] = 'Your answer was not added to the notes for {$a}: they are full. Shorten them in the settings.';
$string['draft_opendiscussion'] = 'Open the discussion';
$string['draft_postgone'] = 'The student\'s post no longer exists.';
$string['draft_publish'] = 'Publish in my name';
$string['draft_published'] = 'Published in the forum.';
$string['draft_title'] = 'Review';
$string['draft_writeyourself'] = 'You can write your answer here, or reply in the forum and discard this.';
$string['duplicate_auto'] = 'This looks like the question in {$a->link}, which already has an answer: have a look there. If yours is different, reply here with @{$a->name} and I will answer it.';
$string['duplicate_draft'] = 'This question was already answered in {$a->link}.';
$string['error_retry'] = 'The AI provider is temporarily unavailable; the question about post {$a} will be tried again later.';
$string['feedback_ask'] = 'Did this help you?';
$string['feedback_badge_helpful'] = 'The student said it helped';
$string['feedback_badge_teacher'] = 'The student asked for a teacher';
$string['feedback_button_helpful'] = 'Yes, it helped';
$string['feedback_button_teacher'] = 'Ask a teacher';
$string['feedback_confirm_helpful'] = 'Did the answer of {$a} help you?';
$string['feedback_confirm_teacher'] = 'Would you rather a teacher answered your question? Your teachers will be told, and {$a} will not post in this discussion any more.';
$string['feedback_helpful'] = 'Yes, thanks';
$string['feedback_notyours'] = 'Only the student who asked the question can answer this.';
$string['feedback_saved_helpful'] = 'Thanks! It helps your teachers know how {$a} is doing.';
$string['feedback_saved_teacher'] = 'Your teachers have been told. {$a} will not post in this discussion any more.';
$string['feedback_teacher'] = 'I would rather a teacher answered';
$string['feedback_title'] = 'Your opinion of the answer';
$string['forum_notice'] = 'In this forum, {$a}, an AI assistant, reads the posts and prepares answers to questions from the course materials. To do so, the posts of each discussion are sent to the AI service this site uses, and teachers see everything it writes.';
$string['forum_notice_howto'] = 'Write @{$a} in your post to get an answer without waiting, or #noIA if you do not want it to answer.';
$string['forum_notice_more'] = 'How it works';
$string['forum_notice_names'] = 'Students\' names are removed first.';
$string['forum_notice_short'] = '{$a} (AI assistant) answers questions in this forum.';
$string['kind_answer'] = 'Drafted answer';
$string['kind_escalated'] = 'Asked for a teacher';
$string['kind_question'] = 'Question for you';
$string['kind_reminder'] = 'Weekly reminder';
$string['messageprovider:pending'] = 'Drafts and questions waiting for you in AI Forum Assistant';
$string['messageprovider:posted'] = 'Answers the AI assistant posted in the forums by itself';
$string['messageprovider:summary'] = 'Weekly summary of the AI assistant\'s work in your courses';
$string['notavailable'] = 'AI Forum Assistant is not available in this course. Ask the site administrator.';
$string['notify_answer_body'] = 'A student asked a question in {$a->course} and the AI drafted an answer. Review it before publishing.';
$string['notify_answer_subject'] = '{$a->name} drafted an answer in {$a->course}';
$string['notify_autoposted_body'] = 'A student asked a question in {$a->course} and {$a->name} answered it in the forum. You can read it there, and edit or delete it like any post.';
$string['notify_autoposted_subject'] = '{$a->name} answered a question in {$a->course}';
$string['notify_duplicate_body'] = 'A student asked a question in {$a->course} that looks like one already answered in another discussion. {$a->name} drafted a reply that points to it.';
$string['notify_duplicate_subject'] = 'A repeated question in {$a->course}';
$string['notify_escalated_body'] = 'A student in {$a->course} would rather a teacher answered their question than {$a->name}. {$a->name} will not post in that discussion any more.';
$string['notify_escalated_subject'] = 'A student asks for a teacher in {$a->course}';
$string['notify_question_body'] = 'A student asked a question in {$a->course} that the assistant could not answer.';
$string['notify_question_subject'] = 'A question for you in {$a->course}';
$string['notify_reminder_body'] = 'The weekly reminder of {$a->course} is waiting for your approval.';
$string['notify_reminder_subject'] = 'The weekly reminder of {$a->course} is ready';
$string['panel'] = 'AI Forum Assistant panel';
$string['panel_empty'] = 'Nothing here.';
$string['panel_from'] = 'Student';
$string['panel_index'] = 'Course materials indexed: {$a->fragments} fragments ({$a->time}).';
$string['panel_index_never'] = 'The course materials have not been indexed yet.';
$string['panel_preview'] = 'Try {$a}';
$string['panel_reindex'] = 'Index now';
$string['panel_reindexed'] = 'Course materials indexed: {$a->fragments} fragments from {$a->sources} sources.';
$string['panel_review'] = 'Review';
$string['panel_settings'] = 'Settings';
$string['panel_show_all'] = 'All';
$string['panel_show_pending'] = 'Waiting for you';
$string['panel_state_auto'] = '{$a->name} answers questions in {$a->forums} forum(s) of this course straight away, without your review.';
$string['panel_state_mixed'] = '{$a->name} answers questions straight away in {$a->auto} forum(s) of this course, and drafts answers for your review in {$a->draft}.';
$string['panel_state_off'] = 'The assistant does not answer questions in this course.';
$string['panel_state_on'] = 'The assistant drafts answers in {$a} forum(s) of this course.';
$string['panel_what'] = 'What';
$string['panel_when'] = 'When';
$string['pluginname'] = 'AI Forum Assistant';
$string['preview_addnotes'] = 'Add what is missing to the notes for {$a}.';
$string['preview_duplicate'] = 'In the forum, it would first point the student to an earlier discussion with the same question: {$a}.';
$string['preview_fragments'] = 'Excerpts of the materials it read ({$a})';
$string['preview_intro'] = 'Ask a question as a student would. {$a} answers it here from the course materials and your notes; nothing is posted in the forums.';
$string['preview_nofragments'] = 'No excerpt of the materials matched the question.';
$string['preview_outcome_ai_error'] = 'The AI provider did not answer. Try again in a moment.';
$string['preview_outcome_for_teacher'] = 'Better answered by a teacher: {$a} would not answer, and would leave it for you.';
$string['preview_outcome_graded_task'] = 'It asks for the solution of graded work: {$a} would leave it for you.';
$string['preview_outcome_not_in_materials'] = 'The course materials and your notes do not answer it: {$a} would leave it for you.';
$string['preview_outcome_not_question'] = 'The AI does not see a question or a request for help here: {$a} would not answer.';
$string['preview_question'] = 'Question';
$string['preview_result'] = 'What {$a} would answer';
$string['preview_submit'] = 'Ask {$a}';
$string['preview_title'] = 'Try {$a}';
$string['privacy:metadata:ai_provider'] = 'To draft an answer, the forum discussion and excerpts of the course materials are sent to the AI provider configured in Moodle\'s AI subsystem.';
$string['privacy:metadata:ai_provider:posttext'] = 'The text of the forum posts of the discussion, with students\' names replaced when the site setting is on.';
$string['privacy:metadata:course'] = 'Settings of the assistant in each course.';
$string['privacy:metadata:course:usermodified'] = 'The teacher who last changed the settings.';
$string['privacy:metadata:draft'] = 'What the assistant prepared for teachers from students\' questions.';
$string['privacy:metadata:draft:authorid'] = 'The student who asked the question.';
$string['privacy:metadata:draft:decidedby'] = 'The teacher who published or discarded the draft.';
$string['privacy:metadata:draft:feedback'] = 'Whether the student who asked found the answer helpful or asked for a teacher.';
$string['privacy:metadata:draft:message'] = 'The drafted answer.';
$string['privacy:metadata:draft:timecreated'] = 'When the draft was made.';
$string['privacy:metadata:draft:timefeedback'] = 'When the student said so.';
$string['privacy:metadata:log'] = 'Audit log of the assistant\'s AI calls and of teachers\' decisions.';
$string['privacy:metadata:log:action'] = 'What happened (publish, discard...).';
$string['privacy:metadata:log:prompt'] = 'The text sent to the AI, which quotes the student\'s question (with names replaced when the site setting is on) or the question a teacher tried. It is removed after the time the site sets (30 days by default).';
$string['privacy:metadata:log:response'] = 'The AI\'s response, removed with the text sent.';
$string['privacy:metadata:log:timecreated'] = 'When it happened.';
$string['privacy:metadata:log:userid'] = 'The teacher who decided, or who tried the assistant.';
$string['privacy:metadata:preference:noticeseen'] = 'The courses whose full notice about the AI assistant the user has already seen; there, a shorter notice is shown.';
$string['reason_ai_error'] = 'The AI provider did not answer.';
$string['reason_daily_limit'] = 'The daily limit of AI calls was reached.';
$string['reason_duplicate'] = 'Already answered in another discussion.';
$string['reason_for_teacher'] = 'Better answered by a teacher.';
$string['reason_graded_task'] = 'It asks for the solution of graded work.';
$string['reason_not_in_materials'] = 'The course materials do not answer it.';
$string['reason_teacher_replied'] = 'A teacher has already replied in this discussion, so it was not posted directly.';
$string['reminder_intro_fallback'] = 'This is what is due in the coming days. Plan your week!';
$string['reminder_subject'] = 'Reminder: this week\'s deadlines';
$string['remindertype_close'] = 'closes';
$string['remindertype_due'] = 'due';
$string['remindertype_expectcompletionon'] = 'expected completion';
$string['remindertype_submissionsclose'] = 'submissions close';
$string['setting_allowedcategories'] = 'Categories';
$string['setting_allowedcategories_desc'] = 'Courses in these categories (and their subcategories) can use it.';
$string['setting_allowedcourses'] = 'Courses';
$string['setting_allowedcourses_desc'] = 'Short names of courses that can use it, one per line or separated by commas.';
$string['setting_assistant_heading'] = 'The assistant';
$string['setting_assistant_heading_desc'] = 'The name and picture of the user that posts the automatic answers and reminders. Its last name is always "(AI assistant)", and its posts always say that it is an AI.';
$string['setting_assistantname'] = 'Name';
$string['setting_assistantname_desc'] = 'Shown as its first name in the forums, and used in its notes and notifications. Empty = Tiko.';
$string['setting_assistantpicture'] = 'Picture';
$string['setting_assistantpicture_desc'] = 'Its profile picture: a square PNG, JPG or GIF image. Empty = Tiko the fox.';
$string['setting_availability_heading'] = 'Where it is available';
$string['setting_availability_heading_desc'] = 'Limit AI Forum Assistant to some categories and/or courses. Leave both empty to make it available everywhere.';
$string['setting_dailylimit'] = 'AI calls per course and day';
$string['setting_dailylimit_desc'] = 'Most questions drafted per course in 24 hours, to keep costs under control. Beyond it, questions go to the teacher without a draft. 0 = no limit.';
$string['setting_enabled'] = 'Enable AI Forum Assistant';
$string['setting_enabled_desc'] = 'Site-wide switch. When off, no course drafts answers or reminders.';
$string['setting_forcenote'] = 'Always mark replies prepared with AI';
$string['setting_forcenote_desc'] = 'Adds "Prepared with the help of AI" to every reply a teacher publishes from a draft, and teachers cannot turn it off. Use it if your institution asks staff to declare the use of AI.';
$string['setting_instruction'] = 'Institution-wide instruction';
$string['setting_instruction_desc'] = 'Optional text added to every request, e.g. a tone or a policy all answers must follow.';
$string['setting_logretention'] = 'Keep the text sent to the AI';
$string['setting_logretention_desc'] = 'How long the log keeps the text sent to the AI (students\' posts, with names replaced when that setting is on) and the AI\'s response. After that they are removed; the date and what happened stay. 0 = keep them.';
$string['setting_redactnames'] = 'Keep students\' names away from the AI';
$string['setting_redactnames_desc'] = 'Before a forum discussion is sent to the AI provider, students\' names, email addresses, usernames and ID numbers are replaced with [STUDENT].';
$string['setting_responsibility'] = 'The AI can be wrong, and this plugin is provided as is, without any warranty (GNU GPL v3 or later). It runs on this site and sends students\' posts to the AI provider configured here; the plugin\'s author receives no data. Your institution is responsible for that data: choose a provider whose terms suit you, tell students (the forum notice helps) and mention it in your privacy policy. It is not meant to grade or assess students, and it is not a channel for personal or urgent matters.';
$string['settings_ainote'] = 'Add "Prepared with the help of AI"';
$string['settings_ainote_help'] = 'Adds that line to the replies you publish from a draft. Not required when you review the reply yourself, but some institutions ask for it.';
$string['settings_answers'] = 'Answers to questions';
$string['settings_enabled'] = 'Answer students\' questions';
$string['settings_enabled_help'] = 'When a student asks something in one of the forums below, the AI prepares an answer from the course materials, your notes and the course dates. In each forum you choose whether you review the answers or the AI assistant posts them straight away.';
$string['settings_forummode_auto'] = '{$a} answers by itself';
$string['settings_forummode_draft'] = 'I review the answers';
$string['settings_forummode_off'] = 'Off';
$string['settings_forums'] = 'Forums';
$string['settings_forums_help'] = 'For each forum: "Off", the assistant does not answer there. "I review the answers", each answer waits in your panel, and you publish it in your name, edited or not, or discard it. "{$a} answers by itself", {$a} posts the answer in the forum straight away, with a note saying it is an AI, and the student can say whether it helped or that they would rather a teacher answered. Either way, questions the materials do not answer and requests for the solution of graded work are left for you, and the assistant does not post in discussions where a teacher has already replied: there its answer waits for you.';
$string['settings_helplevel'] = 'Help on graded work';
$string['settings_helplevel_explain'] = 'Explain';
$string['settings_helplevel_guide'] = 'Guide';
$string['settings_helplevel_help'] = 'Graded activities are never solved. "Guide" keeps answers short and points to the exact part of the materials; "Explain" allows longer explanations with examples, when the materials support them.';
$string['settings_noforums'] = 'This course has no forum where students can post yet.';
$string['settings_notes'] = 'Notes for {$a}';
$string['settings_notes_help'] = 'What students ask that is not in the materials: how the exam works, office hours, where to find something, common mistakes. {$a} uses the notes like the materials. Students do not see them, but they go to the AI service with each question, so do not write personal data in them. When you answer a question {$a} could not, you can add your answer here from the review page.';
$string['settings_notes_toolong'] = 'At most {$a->max} characters ({$a->length} now).';
$string['settings_reminderday'] = 'Day';
$string['settings_reminderdays'] = 'Look ahead';
$string['settings_reminderforum'] = 'Forum';
$string['settings_reminderforum_news'] = 'Announcements';
$string['settings_reminderhour'] = 'Time';
$string['settings_remindermode'] = 'Publishing';
$string['settings_remindermode_auto'] = 'Automatic (posted by the AI assistant)';
$string['settings_remindermode_draft'] = 'I approve it';
$string['settings_remindermode_help'] = '"I approve it": the reminder waits in your panel and is published in your name. "Automatic": the AI assistant posts it, with a note saying it is an AI.';
$string['settings_reminders'] = 'Weekly reminders';
$string['settings_reminders_enabled'] = 'Weekly reminder of upcoming deadlines';
$string['settings_reminders_enabled_help'] = 'Once a week, a post listing the due dates and closing dates of the coming days, taken from the course calendar. The dates and links are written by the plugin, not by the AI, so they are always right; the AI only writes a short opening line.';
$string['settings_saved'] = 'Settings saved.';
$string['settings_summary'] = 'Notifications';
$string['settings_summary_each'] = 'One for each answer it posts';
$string['settings_summary_help'] = 'How you hear about the answers {$a} posts by itself: a notification for each one, or a summary every Monday with what it answered, what students said of it, what is waiting for you and what students asked about most. Questions waiting for you and students asking for a teacher are always notified at once.';
$string['settings_summary_weekly'] = 'A weekly summary';
$string['settings_title'] = 'AI Forum Assistant settings';
$string['settings_wait'] = 'Wait before answering';
$string['settings_wait_help'] = 'Time to wait after a question, so you or a classmate can answer first. If someone from the teaching staff replies in the meantime, the assistant does nothing. 0 = straight away. The answer is prepared the next time Moodle runs its background tasks, so it can take a little longer than this.';
$string['settings_wait_range'] = 'Choose a time between 0 and {$a}.';
$string['source_empty'] = 'No text found';
$string['source_error'] = 'It could not be read';
$string['source_hidden'] = 'Hidden from students: not used';
$string['source_link'] = 'A link: it reads the name and description, not the page it points to';
$string['source_media'] = 'Video, audio or image: it cannot watch or listen to it';
$string['source_ok'] = 'Read';
$string['source_ok_fragments'] = 'Read ({$a} fragment(s))';
$string['source_scanned'] = 'PDF without text (scanned?): it cannot read it';
$string['source_summary'] = 'What {$a->name} can read: {$a->total} activities and files; {$a->problems} it cannot read, and {$a->links} link(s) whose page it does not open';
$string['source_unsupported'] = 'A file type it cannot read';
$string['status_autoposted'] = 'Posted by {$a}';
$string['status_discarded'] = 'Discarded';
$string['status_pending'] = 'Waiting';
$string['status_published'] = 'Published';
$string['summary_drafted'] = '{$a} answer(s) drafted for your review.';
$string['summary_feedback'] = 'Students said {$a->helpful} answer(s) helped them, and {$a->escalated} asked for a teacher instead.';
$string['summary_forteacher'] = '{$a} question(s) it could not answer, left for you.';
$string['summary_materials'] = 'Materials {$a} cited most:';
$string['summary_panel'] = 'Open the panel';
$string['summary_period'] = 'From {$a->from} to {$a->to}.';
$string['summary_posted'] = '{$a->name} answered {$a->count} question(s) in the forums.';
$string['summary_subject'] = '{$a->name}\'s week in {$a->course}';
$string['summary_waiting'] = 'Waiting for you now: {$a}.';
$string['summary_words'] = 'Words that came up most in the questions:';
$string['task_clean_log'] = 'Remove old texts sent to the AI from the log';
$string['task_refresh_indexes'] = 'Refresh the indexes of the course materials';
$string['task_send_reminders'] = 'Prepare the weekly reminders';
$string['task_send_summaries'] = 'Send the weekly summaries to teachers';
$string['tiko_description'] = '<p>I am {$a}, an AI assistant. I answer questions and post reminders in some course forums. What I write can contain mistakes, and your teacher sees all of it.</p>';
$string['tiko_lastname'] = '(AI assistant)';
$string['tikonote_answer'] = 'I am {$a}, an AI assistant. This answer was written automatically and may contain mistakes; your teacher can see it.';
$string['tikonote_reminder'] = 'I am {$a}, an AI assistant. The dates come from the course calendar.';
