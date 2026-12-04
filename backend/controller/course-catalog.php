<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

function loadAcademyCatalog(PDO $db): array
{
    $rows = $db->query("SELECT c.*, p.code AS prerequisite_code, pp.code AS parent_program_code FROM courses c LEFT JOIN courses p ON p.id = c.prerequisite_course_id LEFT JOIN courses pp ON pp.id = c.parent_program_id WHERE c.status = 'published' ORDER BY c.position, c.id")->fetchAll();
    $modules = $db->query("SELECT m.* FROM modules m JOIN courses c ON c.id = m.course_id WHERE c.status = 'published' ORDER BY m.position, m.id")->fetchAll();
    $lessons = $db->query("SELECT l.* FROM lessons l JOIN modules m ON m.id = l.module_id JOIN courses c ON c.id = m.course_id WHERE c.status = 'published' ORDER BY l.position, l.id")->fetchAll();
    $byModule = [];
    foreach ($lessons as $lesson) $byModule[$lesson['module_id']][] = $lesson;
    $byCourse = [];

    foreach ($modules as $module) {
        $module['items'] = $byModule[$module['id']] ?? [];
        $byCourse[$module['course_id']][] = $module;
    }

    $catalog = [];
    $trainersByCourse = [];
    foreach ($db->query('SELECT i.*, ci.course_id, ci.position FROM course_instructors ci JOIN instructors i ON i.id = ci.instructor_id ORDER BY ci.position, i.id')->fetchAll() as $trainer) {
        $trainersByCourse[$trainer['course_id']][] = $trainer;
    }

    foreach ($rows as $row) {
        if (in_array($row['code'], ['CSPM', 'CSPS'], true)) {
            $row['prerequisite_course_id'] = null;
            $row['prerequisite_code'] = null;
        }
        $row['level'] = match ($row['code']) {
            'CLPA' => 'Professional',
            'HELP' => 'Master',
            default => null,
        };
        if ($row['code'] === 'CSPS') {
            $row['audience'] = 'Learners pursuing Certified SmartPlanner Singapore (CSPS).';
        }
        $detailsModules = [];
        $playerModules = [];
        $lessonMinutes = [];
        $lessonContents = [];
        $lessonVideos = [];

        foreach ($byCourse[$row['id']] ?? [] as $module) {
            $previewContent = $module['is_preview'] ? trim($module['items'][0]['content'] ?? '') : '';
            $detailsModules[] = ['id' => (int) $module['id'], 'title' => $module['title'], 'description' => $module['description'] ?? '', 'lessons' => count($module['items']), 'duration' => $module['duration'] ?? '', 'preview' => $previewContent !== '', 'preview_content' => $previewContent];
            $playerModules[] = ['id' => (int) $module['id'], 'title' => $module['player_title'] ?? $module['title'], 'lessons' => array_column($module['items'], 'title')];
            foreach ($module['items'] as $lesson) {
                $lessonMinutes[] = $lesson['estimated_minutes'] === null ? null : (int) $lesson['estimated_minutes'];
                $lessonContents[] = $lesson['content'];
                $lessonVideos[] = $lesson['video_url'] ?? 'assets/video/testvideo.mp4';
            }
        }

        $row['id'] = (int) $row['id'];
        $row['benefits'] = ($row['benefits'] ?? null) === null ? null : json_decode($row['benefits'], true, 512, JSON_THROW_ON_ERROR);
        $row['content_cards'] = ($row['content_cards'] ?? null) === null ? null : json_decode($row['content_cards'], true, 512, JSON_THROW_ON_ERROR);
        $row['prerequisite_id'] = $row['prerequisite_course_id'] === null ? null : (int) $row['prerequisite_course_id'];
        $row['prerequisite'] = $row['prerequisite_code'];
        $row['payment_amount'] = $row['price'];
        $row['price'] = (float) $row['price'] === 0.0 ? 'Free' : $row['currency'] . number_format((float) $row['price'], 2, '.', '');
        foreach (['description', 'cover', 'style', 'region', 'category'] as $field) $row[$field] ??= '';
        $row['details'] = ['overview' => $row['overview'] ?? '', 'audience' => $row['audience'] ?? '', 'duration' => $row['duration'] ?? '', 'certificate' => $row['certificate_description'] ?? '', 'pass_rate' => (int) $row['pass_rate'], 'modules' => $detailsModules];
        $row['player_modules'] = $playerModules;
        $row['trainers'] = $trainersByCourse[$row['id']] ?? [];
        $row['lesson_minutes'] = $lessonMinutes;
        $row['lesson_contents'] = $lessonContents;
        $row['lesson_videos'] = $lessonVideos;
        // The catalog is keyed by the database ID, which may contain gaps.
        $catalog[$row['id']] = $row;
    }
    
    return $catalog;
}
