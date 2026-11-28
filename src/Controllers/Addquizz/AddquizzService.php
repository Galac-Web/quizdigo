<?php
declare(strict_types=1);

namespace Evasystem\Controllers\Addquizz;

use Evasystem\Core\Addquizz\AddquizzModel;
use Exception;

class AddquizzService
{
    /** Înlocuiește &nbsp; / U+00A0 cu spațiu în toate textele (nu atinge URL-urile). */
    public static function cleanStrings($value, string $key = '')
    {
        if (is_array($value)) {
            foreach ($value as $childKey => $childValue) {
                $value[$childKey] = self::cleanStrings($childValue, (string)$childKey);
            }
            return $value;
        }
        if (is_string($value) && !preg_match('/url|src|image|background|data/i', $key)) {
            $value = str_ireplace(['&nbsp;', '&#160;', '&#xa0;'], ' ', $value);
            $value = str_replace("\u{00A0}", ' ', $value);
            $value = preg_replace('/[ \t]{2,}/u', ' ', $value) ?? $value;
        }
        return $value;
    }

    public function saveQuiz(array $payload, int $idUser): array
    {
        if ($idUser <= 0) {
            throw new Exception('Utilizator nelogat.');
        }

        if (empty($payload)) {
            throw new Exception('Date invalide.');
        }

        // &nbsp; și spațiile neseparabile devin spații normale (în joc apărea „numele&nbsp;”)
        $payload = self::cleanStrings($payload);

        $settings = $payload['settings'] ?? [];
        $slides   = $payload['slides'] ?? [];

        if (!is_array($settings)) {
            $settings = [];
        }

        if (!is_array($slides)) {
            $slides = [];
        }

        $idQuiz = isset($payload['id_quiz']) ? (int)$payload['id_quiz'] : 0;
        $idFolder = isset($payload['id_folder']) && $payload['id_folder'] !== ''
            ? (int)$payload['id_folder']
            : null;

        // Fără „Quiz fără titlu” în listă: titlul setat, altfel prima întrebare, altfel „Draft” cu data.
        $quizTitle = trim((string)($settings['title'] ?? ''));
        if ($quizTitle === '') {
            foreach ($slides as $slideItem) {
                $candidate = trim(strip_tags((string)($slideItem['title'] ?? '')));
                if ($candidate !== '') {
                    $quizTitle = mb_substr($candidate, 0, 120);
                    break;
                }
            }
        }
        if ($quizTitle === '') {
            $quizTitle = 'Draft ' . date('d.m.Y H:i');
        }

        $visibility = !empty($settings['visibility']) ? (string)$settings['visibility'] : 'private';
        $lang       = !empty($settings['lang']) ? (string)$settings['lang'] : 'ro';
        $coverImage = !empty($settings['coverImage']) ? (string)$settings['coverImage'] : null;
        $themeUrl   = !empty($settings['themeUrl']) ? (string)$settings['themeUrl'] : null;
        $musicUrl   = !empty($settings['musicUrl']) ? (string)$settings['musicUrl'] : null;

        $normalizedPayload = $payload;
        $normalizedPayload['id_user'] = $idUser;

        $continutJson = json_encode($normalizedPayload, JSON_UNESCAPED_UNICODE);

        if ($continutJson === false) {
            throw new Exception('Nu s-a putut genera JSON-ul quizului.');
        }

        $dataForDb = [
            'titlu'         => $quizTitle,
            'continut_json' => $continutJson,
            'id_folder'     => $idFolder,
            'title'         => $quizTitle,
            'visibility'    => $visibility,
            'lang'          => $lang,
            'cover_image'   => $coverImage,
            'theme_url'     => $themeUrl,
            'music_url'     => $musicUrl,
        ];

        if ($idQuiz > 0) {
            $existing = AddquizzModel::getQuizById($idQuiz, $idUser);
            if (!$existing) {
                throw new Exception('Quizul nu există sau nu aparține utilizatorului.');
            }

            AddquizzModel::updateQuiz($idQuiz, $idUser, $dataForDb);

            return [
                'success' => true,
                'message' => 'Quiz actualizat cu succes.',
                'id_quiz' => $idQuiz,
                'randomn_id' => $existing['randomn_id'] ?? '',
            ];
        }

        $randomnId = AddquizzModel::generateRandomnId();

        $insertId = AddquizzModel::createQuiz([
            'randomn_id'    => $randomnId,
            'id_user'       => $idUser,
            'titlu'         => $dataForDb['titlu'],
            'continut_json' => $dataForDb['continut_json'],
            'id_folder'     => $dataForDb['id_folder'],
            'title'         => $dataForDb['title'],
            'visibility'    => $dataForDb['visibility'],
            'lang'          => $dataForDb['lang'],
            'cover_image'   => $dataForDb['cover_image'],
            'theme_url'     => $dataForDb['theme_url'],
            'music_url'     => $dataForDb['music_url'],
        ]);

        return [
            'success' => true,
            'message' => 'Quiz creat cu succes.',
            'id_quiz' => $insertId,
            'randomn_id' => $randomnId,
        ];
    }
}