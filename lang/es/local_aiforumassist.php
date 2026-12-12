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
 * Spanish strings for AI Forum Assistant.
 *
 * @package    local_aiforumassist
 * @copyright  2026 Hernán Díaz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['about_feedback'] = 'Bajo cada respuesta que publica {$a}, el alumno que preguntó puede decir si le ha ayudado o si prefiere que le conteste el profesor. Si pide al profesor, se avisa a los profesores y {$a} deja de publicar en esa discusión.';
$string['about_forums'] = '{$a}, un asistente de IA, responde preguntas en estos foros del curso:';
$string['about_how'] = 'En esos foros, {$a} lee los mensajes y prepara respuestas a las preguntas con los materiales del curso. Para ello, los mensajes de cada debate se envían al servicio de IA que usa este sitio, y los profesores ven todo lo que escribe.';
$string['about_mistakes'] = 'Lo que escribe {$a} puede contener errores. Tus profesores lo ven todo y tienen la última palabra.';
$string['about_noforums'] = '{$a}, el asistente de IA, no responde preguntas en este curso por ahora.';
$string['about_title'] = 'Sobre {$a}, el asistente de IA';
$string['aiforumassist:manage'] = 'Configurar AI Forum Assistant en un curso y revisar lo que prepara';
$string['aiforumassist:teachingstaff'] = 'Contar como profesorado para AI Forum Assistant: no responde a sus mensajes y les deja las discusiones en las que contestan';
$string['ainote'] = 'Preparada con ayuda de IA.';
$string['answer_sources'] = 'Más información en:';
$string['draft_addedtonotes'] = 'Tu respuesta se ha añadido a las notas para {$a}.';
$string['draft_addtonotes'] = 'Añadir mi respuesta a las notas para {$a}';
$string['draft_addtonotes_help'] = 'La pregunta y tu respuesta se añaden a las notas para {$a}, sin el nombre del alumno, para que pueda responder la misma pregunta la próxima vez. Puedes editar las notas en los ajustes.';
$string['draft_alreadydecided'] = 'Esto ya se publicó o se descartó.';
$string['draft_askedby'] = 'Pregunta de {$a->name}, {$a->time}';
$string['draft_discard'] = 'Descartar';
$string['draft_discarded'] = 'Descartado.';
$string['draft_intro_answer'] = 'Comprueba la respuesta y sus fuentes antes de publicarla: saldrá con tu nombre.';
$string['draft_intro_duplicate'] = 'Esta pregunta parece una ya respondida en otra discusión. El borrador remite al alumno a ella: comprueba que es la misma pregunta antes de publicarlo.';
$string['draft_intro_reminder'] = 'Las fechas y los enlaces salen del calendario del curso. Se publicará con tu nombre.';
$string['draft_message'] = 'Mensaje';
$string['draft_notesfull'] = 'Tu respuesta no se ha añadido a las notas para {$a}: están llenas. Acórtalas en los ajustes.';
$string['draft_opendiscussion'] = 'Abrir la discusión';
$string['draft_postgone'] = 'El mensaje del alumno ya no existe.';
$string['draft_publish'] = 'Publicar con mi nombre';
$string['draft_published'] = 'Publicado en el foro.';
$string['draft_title'] = 'Revisar';
$string['draft_writeyourself'] = 'Puedes escribir aquí tu respuesta, o contestar en el foro y descartar esto.';
$string['duplicate_auto'] = 'Parece la misma pregunta que {$a->link}, que ya tiene respuesta: échale un vistazo. Si la tuya es distinta, responde aquí con @{$a->name} y te la contesto.';
$string['duplicate_draft'] = 'Esta pregunta ya se respondió en {$a->link}.';
$string['error_retry'] = 'El proveedor de IA no está disponible ahora mismo; la pregunta del mensaje {$a} se volverá a intentar más tarde.';
$string['feedback_ask'] = '¿Te ha ayudado?';
$string['feedback_badge_helpful'] = 'Al alumno le ha ayudado';
$string['feedback_badge_teacher'] = 'El alumno ha pedido al profesor';
$string['feedback_button_helpful'] = 'Sí, me ha ayudado';
$string['feedback_button_teacher'] = 'Pedir respuesta al profesor';
$string['feedback_confirm_helpful'] = '¿Te ha ayudado la respuesta de {$a}?';
$string['feedback_confirm_teacher'] = '¿Prefieres que te conteste el profesor? Se avisará a tus profesores, y {$a} dejará de publicar en esta discusión.';
$string['feedback_helpful'] = 'Sí, gracias';
$string['feedback_notyours'] = 'Solo el alumno que hizo la pregunta puede responder a esto.';
$string['feedback_saved_helpful'] = '¡Gracias! Así tus profesores saben cómo lo está haciendo {$a}.';
$string['feedback_saved_teacher'] = 'Se ha avisado a tus profesores. {$a} ya no publicará en esta discusión.';
$string['feedback_teacher'] = 'Prefiero que me conteste el profesor';
$string['feedback_title'] = 'Tu opinión sobre la respuesta';
$string['forum_notice'] = 'En este foro, {$a}, un asistente de IA, lee los mensajes y prepara respuestas a las preguntas con los materiales del curso. Para ello, los mensajes de cada debate se envían al servicio de IA que usa este sitio, y los profesores ven todo lo que escribe.';
$string['forum_notice_howto'] = 'Escribe @{$a} en tu mensaje para que responda sin esperar, o #noIA si no quieres que responda.';
$string['forum_notice_more'] = 'Cómo funciona';
$string['forum_notice_names'] = 'Antes se quitan los nombres de los alumnos.';
$string['forum_notice_short'] = '{$a} (asistente de IA) responde preguntas en este foro.';
$string['kind_answer'] = 'Respuesta preparada';
$string['kind_escalated'] = 'Pide al profesor';
$string['kind_question'] = 'Pregunta para ti';
$string['kind_reminder'] = 'Recordatorio semanal';
$string['messageprovider:pending'] = 'Borradores y preguntas que te esperan en AI Forum Assistant';
$string['messageprovider:posted'] = 'Respuestas que el asistente de IA ha publicado por su cuenta en los foros';
$string['messageprovider:summary'] = 'Resumen semanal del trabajo del asistente de IA en tus cursos';
$string['notavailable'] = 'AI Forum Assistant no está disponible en este curso. Consulta con la administración del sitio.';
$string['notify_answer_body'] = 'Un alumno ha preguntado algo en {$a->course} y la IA ha preparado una respuesta. Revísala antes de publicarla.';
$string['notify_answer_subject'] = '{$a->name} ha preparado una respuesta en {$a->course}';
$string['notify_autoposted_body'] = 'Un alumno ha preguntado algo en {$a->course} y {$a->name} le ha respondido en el foro. Puedes leer la respuesta allí, y editarla o borrarla como cualquier mensaje.';
$string['notify_autoposted_subject'] = '{$a->name} ha respondido una pregunta en {$a->course}';
$string['notify_duplicate_body'] = 'Un alumno ha hecho en {$a->course} una pregunta que parece ya respondida en otra discusión. {$a->name} ha preparado una respuesta que remite a ella.';
$string['notify_duplicate_subject'] = 'Una pregunta repetida en {$a->course}';
$string['notify_escalated_body'] = 'Un alumno de {$a->course} prefiere que su pregunta la conteste un profesor y no {$a->name}. {$a->name} ya no publicará en esa discusión.';
$string['notify_escalated_subject'] = 'Un alumno pide respuesta del profesor en {$a->course}';
$string['notify_question_body'] = 'Un alumno ha preguntado algo en {$a->course} que el asistente no ha podido responder.';
$string['notify_question_subject'] = 'Una pregunta para ti en {$a->course}';
$string['notify_reminder_body'] = 'El recordatorio semanal de {$a->course} espera tu aprobación.';
$string['notify_reminder_subject'] = 'El recordatorio semanal de {$a->course} está listo';
$string['panel'] = 'Panel de AI Forum Assistant';
$string['panel_empty'] = 'No hay nada aquí.';
$string['panel_from'] = 'Alumno';
$string['panel_index'] = 'Materiales del curso indexados: {$a->fragments} fragmentos ({$a->time}).';
$string['panel_index_never'] = 'Los materiales del curso aún no se han indexado.';
$string['panel_preview'] = 'Probar a {$a}';
$string['panel_reindex'] = 'Indexar ahora';
$string['panel_reindexed'] = 'Materiales del curso indexados: {$a->fragments} fragmentos de {$a->sources} fuentes.';
$string['panel_review'] = 'Revisar';
$string['panel_settings'] = 'Ajustes';
$string['panel_show_all'] = 'Todo';
$string['panel_show_pending'] = 'Pendiente de ti';
$string['panel_state_auto'] = '{$a->name} responde directamente, sin tu revisión, en {$a->forums} foro(s) de este curso.';
$string['panel_state_mixed'] = '{$a->name} responde directamente las preguntas en {$a->auto} foro(s) de este curso, y te prepara borradores para revisar en {$a->draft}.';
$string['panel_state_off'] = 'El asistente no responde dudas en este curso.';
$string['panel_state_on'] = 'El asistente prepara respuestas en {$a} foro(s) de este curso.';
$string['panel_what'] = 'Qué';
$string['panel_when'] = 'Cuándo';
$string['pluginname'] = 'AI Forum Assistant';
$string['preview_addnotes'] = 'Añade lo que falta a las notas para {$a}.';
$string['preview_duplicate'] = 'En el foro, primero remitiría al alumno a una discusión anterior con la misma pregunta: {$a}.';
$string['preview_fragments'] = 'Fragmentos de los materiales que ha leído ({$a})';
$string['preview_intro'] = 'Haz una pregunta como la haría un alumno. {$a} la responde aquí con los materiales del curso y tus notas; no se publica nada en los foros.';
$string['preview_nofragments'] = 'Ningún fragmento de los materiales coincide con la pregunta.';
$string['preview_outcome_ai_error'] = 'El proveedor de IA no ha respondido. Inténtalo de nuevo en un momento.';
$string['preview_outcome_for_teacher'] = 'Mejor que la responda un profesor: {$a} no respondería y te la dejaría a ti.';
$string['preview_outcome_graded_task'] = 'Pide la solución de un trabajo evaluable: {$a} te la dejaría a ti.';
$string['preview_outcome_not_in_materials'] = 'Ni los materiales del curso ni tus notas la responden: {$a} te la dejaría a ti.';
$string['preview_outcome_not_question'] = 'La IA no ve aquí una pregunta ni una petición de ayuda: {$a} no respondería.';
$string['preview_question'] = 'Pregunta';
$string['preview_result'] = 'Lo que respondería {$a}';
$string['preview_submit'] = 'Preguntar a {$a}';
$string['preview_title'] = 'Probar a {$a}';
$string['privacy:metadata:ai_provider'] = 'Para preparar una respuesta se envían la discusión del foro y fragmentos de los materiales del curso al proveedor de IA configurado en el subsistema de IA de Moodle.';
$string['privacy:metadata:ai_provider:posttext'] = 'El texto de los mensajes de la discusión, con los nombres de los alumnos sustituidos si el ajuste del sitio está activado.';
$string['privacy:metadata:course'] = 'Ajustes del asistente en cada curso.';
$string['privacy:metadata:course:usermodified'] = 'El profesor que cambió los ajustes por última vez.';
$string['privacy:metadata:draft'] = 'Lo que el asistente prepara para el profesorado a partir de las preguntas de los alumnos.';
$string['privacy:metadata:draft:authorid'] = 'El alumno que hizo la pregunta.';
$string['privacy:metadata:draft:decidedby'] = 'El profesor que publicó o descartó el borrador.';
$string['privacy:metadata:draft:feedback'] = 'Si al alumno que preguntó le ayudó la respuesta o pidió que le contestara el profesor.';
$string['privacy:metadata:draft:message'] = 'La respuesta preparada.';
$string['privacy:metadata:draft:timecreated'] = 'Cuándo se preparó el borrador.';
$string['privacy:metadata:draft:timefeedback'] = 'Cuándo lo dijo.';
$string['privacy:metadata:log'] = 'Registro de las llamadas del asistente a la IA y de las decisiones del profesorado.';
$string['privacy:metadata:log:action'] = 'Qué ocurrió (publicar, descartar...).';
$string['privacy:metadata:log:prompt'] = 'El texto enviado a la IA, que cita la pregunta del alumno (con los nombres sustituidos si el ajuste del sitio está activado) o la pregunta con la que un profesor probó el asistente. Se borra pasado el tiempo que fija el sitio (30 días por defecto).';
$string['privacy:metadata:log:response'] = 'La respuesta de la IA, que se borra con el texto enviado.';
$string['privacy:metadata:log:timecreated'] = 'Cuándo ocurrió.';
$string['privacy:metadata:log:userid'] = 'El profesor que decidió, o que probó el asistente.';
$string['privacy:metadata:preference:noticeseen'] = 'Los cursos cuyo aviso completo sobre el asistente de IA ya ha visto el usuario; en ellos se muestra un aviso más corto.';
$string['reason_ai_error'] = 'El proveedor de IA no respondió.';
$string['reason_daily_limit'] = 'Se alcanzó el límite diario de llamadas a la IA.';
$string['reason_duplicate'] = 'Ya respondida en otra discusión.';
$string['reason_for_teacher'] = 'Mejor que la responda un profesor.';
$string['reason_graded_task'] = 'Pide la solución de un trabajo evaluable.';
$string['reason_not_in_materials'] = 'Los materiales del curso no la responden.';
$string['reason_teacher_replied'] = 'Un profesor ya ha respondido en esta discusión, así que no se ha publicado directamente.';
$string['reminder_intro_fallback'] = 'Esto es lo que vence en los próximos días. ¡Organiza tu semana!';
$string['reminder_subject'] = 'Recordatorio: lo que vence esta semana';
$string['remindertype_close'] = 'cierre';
$string['remindertype_due'] = 'entrega';
$string['remindertype_expectcompletionon'] = 'fecha prevista para completarla';
$string['remindertype_submissionsclose'] = 'cierre de envíos';
$string['setting_allowedcategories'] = 'Categorías';
$string['setting_allowedcategories_desc'] = 'Los cursos de estas categorías (y sus subcategorías) pueden usarlo.';
$string['setting_allowedcourses'] = 'Cursos';
$string['setting_allowedcourses_desc'] = 'Nombres cortos de los cursos que pueden usarlo, uno por línea o separados por comas.';
$string['setting_assistant_heading'] = 'El asistente';
$string['setting_assistant_heading_desc'] = 'El nombre y la foto del usuario que publica las respuestas y los recordatorios automáticos. Su apellido es siempre "(asistente de IA)", y sus mensajes dicen siempre que es una IA.';
$string['setting_assistantname'] = 'Nombre';
$string['setting_assistantname_desc'] = 'Aparece como su nombre en los foros, y en sus notas y notificaciones. Vacío = Tiko.';
$string['setting_assistantpicture'] = 'Foto';
$string['setting_assistantpicture_desc'] = 'Su foto de perfil: una imagen cuadrada PNG, JPG o GIF. Vacía = Tiko el zorro.';
$string['setting_availability_heading'] = 'Dónde está disponible';
$string['setting_availability_heading_desc'] = 'Limita AI Forum Assistant a algunas categorías y/o cursos. Deja ambos ajustes vacíos para que esté disponible en todos.';
$string['setting_dailylimit'] = 'Llamadas a la IA por curso y día';
$string['setting_dailylimit_desc'] = 'Máximo de preguntas que se preparan por curso en 24 horas, para controlar el coste. Por encima, las preguntas llegan al profesor sin borrador. 0 = sin límite.';
$string['setting_enabled'] = 'Activar AI Forum Assistant';
$string['setting_enabled_desc'] = 'Interruptor general. Desactivado, ningún curso prepara respuestas ni recordatorios.';
$string['setting_forcenote'] = 'Marcar siempre las respuestas preparadas con IA';
$string['setting_forcenote_desc'] = 'Añade "Preparada con ayuda de IA" a todas las respuestas que el profesorado publique desde un borrador, sin opción a quitarlo. Úsalo si tu institución pide declarar el uso de la IA.';
$string['setting_instruction'] = 'Instrucción de la institución';
$string['setting_instruction_desc'] = 'Texto opcional que se añade a todas las peticiones; por ejemplo, un tono o una política que deben seguir todas las respuestas.';
$string['setting_logretention'] = 'Guardar el texto enviado a la IA';
$string['setting_logretention_desc'] = 'Cuánto tiempo guarda el registro el texto enviado a la IA (los mensajes de los alumnos, con los nombres sustituidos si ese ajuste está activado) y la respuesta de la IA. Después se borran; se conservan la fecha y lo que ocurrió. 0 = guardarlos siempre.';
$string['setting_redactnames'] = 'No enviar los nombres de los alumnos a la IA';
$string['setting_redactnames_desc'] = 'Antes de enviar una discusión del foro al proveedor de IA, se sustituyen el nombre, el correo, el nombre de usuario y el número de ID de los alumnos por [STUDENT].';
$string['setting_responsibility'] = 'La IA puede equivocarse, y este plugin se ofrece tal cual, sin ninguna garantía (GNU GPL v3 o posterior). Funciona en este sitio y envía los mensajes de los alumnos al proveedor de IA configurado aquí; el autor del plugin no recibe ningún dato. Tu institución es responsable de esos datos: elige un proveedor cuyas condiciones te encajen, informa a los alumnos (el aviso del foro ayuda) y menciónalo en tu política de privacidad. No está pensado para calificar ni evaluar a los alumnos, ni es un canal para asuntos personales o urgentes.';
$string['settings_ainote'] = 'Añadir "Preparada con ayuda de IA"';
$string['settings_ainote_help'] = 'Añade esa línea a las respuestas que publiques desde un borrador. No es obligatoria cuando revisas tú la respuesta, pero algunas instituciones la piden.';
$string['settings_answers'] = 'Respuestas a las dudas';
$string['settings_enabled'] = 'Responder las dudas de los alumnos';
$string['settings_enabled_help'] = 'Cuando un alumno pregunta algo en uno de los foros de abajo, la IA prepara una respuesta con los materiales del curso, tus notas y las fechas del curso. En cada foro eliges si revisas tú las respuestas o las publica directamente el asistente de IA.';
$string['settings_forummode_auto'] = '{$a} responde por su cuenta';
$string['settings_forummode_draft'] = 'Reviso yo las respuestas';
$string['settings_forummode_off'] = 'Desactivado';
$string['settings_forums'] = 'Foros';
$string['settings_forums_help'] = 'Para cada foro: "Desactivado", el asistente no responde en él. "Reviso yo las respuestas", cada respuesta espera en tu panel y tú la publicas con tu nombre, editada o no, o la descartas. "{$a} responde por su cuenta", {$a} publica la respuesta en el foro directamente, con una nota que dice que es una IA, y el alumno puede decir si le ha ayudado o si prefiere que le conteste el profesor. En los dos casos, las preguntas que los materiales no responden y las que piden la solución de un trabajo evaluable se quedan para ti, y el asistente no publica en discusiones en las que ya ha contestado un profesor: allí su respuesta te espera.';
$string['settings_helplevel'] = 'Ayuda en trabajos evaluables';
$string['settings_helplevel_explain'] = 'Explicar';
$string['settings_helplevel_guide'] = 'Orientar';
$string['settings_helplevel_help'] = 'Las actividades evaluables nunca se resuelven. "Orientar" da respuestas breves y señala la parte exacta de los materiales; "Explicar" permite explicaciones más largas, con ejemplos, cuando los materiales las respaldan.';
$string['settings_noforums'] = 'Este curso aún no tiene ningún foro en el que puedan escribir los alumnos.';
$string['settings_notes'] = 'Notas para {$a}';
$string['settings_notes_help'] = 'Lo que preguntan los alumnos y no está en los materiales: cómo es el examen, las tutorías, dónde encontrar algo, errores frecuentes. {$a} usa las notas como los materiales. Los alumnos no las ven, pero van al servicio de IA con cada pregunta, así que no escribas en ellas datos personales. Cuando respondes una pregunta que {$a} no pudo responder, puedes añadir aquí tu respuesta desde la página de revisión.';
$string['settings_notes_toolong'] = 'Como máximo {$a->max} caracteres (ahora {$a->length}).';
$string['settings_reminderday'] = 'Día';
$string['settings_reminderdays'] = 'Días que abarca';
$string['settings_reminderforum'] = 'Foro';
$string['settings_reminderforum_news'] = 'Avisos';
$string['settings_reminderhour'] = 'Hora';
$string['settings_remindermode'] = 'Publicación';
$string['settings_remindermode_auto'] = 'Automática (lo publica el asistente de IA)';
$string['settings_remindermode_draft'] = 'Lo apruebo yo';
$string['settings_remindermode_help'] = '"Lo apruebo yo": el recordatorio espera en tu panel y se publica con tu nombre. "Automática": lo publica el asistente de IA, con una nota que dice que es una IA.';
$string['settings_reminders'] = 'Recordatorios semanales';
$string['settings_reminders_enabled'] = 'Recordatorio semanal de las próximas entregas';
$string['settings_reminders_enabled_help'] = 'Una vez a la semana, un mensaje con las entregas y cierres de los próximos días, sacados del calendario del curso. Las fechas y enlaces los pone el plugin, no la IA, así que siempre son correctos; la IA solo escribe una frase de introducción.';
$string['settings_saved'] = 'Ajustes guardados.';
$string['settings_summary'] = 'Notificaciones';
$string['settings_summary_each'] = 'Una por cada respuesta que publica';
$string['settings_summary_help'] = 'Cómo te enteras de las respuestas que {$a} publica por su cuenta: una notificación por cada una, o un resumen cada lunes con lo que respondió, lo que dijeron los alumnos, lo que te espera y lo que más se preguntó. Las preguntas que te esperan y los alumnos que piden al profesor se notifican siempre al momento.';
$string['settings_summary_weekly'] = 'Un resumen semanal';
$string['settings_title'] = 'Ajustes de AI Forum Assistant';
$string['settings_wait'] = 'Esperar antes de responder';
$string['settings_wait_help'] = 'Tiempo que se espera tras una pregunta, para que puedas contestar tú o un compañero. Si alguien del profesorado responde mientras tanto, el asistente no hace nada. 0 = enseguida. La respuesta se prepara la próxima vez que Moodle ejecuta sus tareas en segundo plano, así que puede tardar algo más.';
$string['settings_wait_range'] = 'Elige un tiempo entre 0 y {$a}.';
$string['source_empty'] = 'Sin texto';
$string['source_error'] = 'No se ha podido leer';
$string['source_hidden'] = 'Oculto a los alumnos: no se usa';
$string['source_link'] = 'Un enlace: lee el nombre y la descripción, no la página a la que apunta';
$string['source_media'] = 'Vídeo, audio o imagen: no puede verlo ni escucharlo';
$string['source_ok'] = 'Leído';
$string['source_ok_fragments'] = 'Leído ({$a} fragmento(s))';
$string['source_scanned'] = 'PDF sin texto (¿escaneado?): no puede leerlo';
$string['source_summary'] = 'Lo que puede leer {$a->name}: {$a->total} actividades y archivos; {$a->problems} que no puede leer y {$a->links} enlace(s) cuya página no abre';
$string['source_unsupported'] = 'Un tipo de archivo que no sabe leer';
$string['status_autoposted'] = 'Publicada por {$a}';
$string['status_discarded'] = 'Descartada';
$string['status_pending'] = 'Pendiente';
$string['status_published'] = 'Publicada';
$string['summary_drafted'] = '{$a} respuesta(s) preparada(s) para que las revises.';
$string['summary_feedback'] = 'Los alumnos dijeron que {$a->helpful} respuesta(s) les ayudaron, y {$a->escalated} pidieron que les contestara el profesor.';
$string['summary_forteacher'] = '{$a} pregunta(s) que no pudo responder y te dejó a ti.';
$string['summary_materials'] = 'Materiales que más citó {$a}:';
$string['summary_panel'] = 'Abrir el panel';
$string['summary_period'] = 'Del {$a->from} al {$a->to}.';
$string['summary_posted'] = '{$a->name} respondió {$a->count} pregunta(s) en los foros.';
$string['summary_subject'] = 'La semana de {$a->name} en {$a->course}';
$string['summary_waiting'] = 'Esperándote ahora: {$a}.';
$string['summary_words'] = 'Palabras que más salieron en las preguntas:';
$string['task_clean_log'] = 'Borrar del registro los textos antiguos enviados a la IA';
$string['task_refresh_indexes'] = 'Actualizar los índices de los materiales de los cursos';
$string['task_send_reminders'] = 'Preparar los recordatorios semanales';
$string['task_send_summaries'] = 'Enviar los resúmenes semanales a los profesores';
$string['tiko_description'] = '<p>Soy {$a}, un asistente de IA. Respondo dudas y publico recordatorios en algunos foros de los cursos. Lo que escribo puede contener errores, y tu profesor lo ve todo.</p>';
$string['tiko_lastname'] = '(asistente de IA)';
$string['tikonote_answer'] = 'Soy {$a}, un asistente de IA. Esta respuesta se ha generado automáticamente y puede contener errores; tu profesor la verá.';
$string['tikonote_reminder'] = 'Soy {$a}, un asistente de IA. Las fechas salen del calendario del curso.';
