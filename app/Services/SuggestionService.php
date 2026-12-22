<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Database;

/**
 * Wording suggestion engine.
 *
 * Default behaviour: fully LOCAL templates composed from the user's real
 * inputs (role, company, skills). Every suggestion carries the disclaimer
 * that the writer must verify every achievement and metric against facts;
 * the system never publishes wording on the user's behalf (status=pending
 * until explicitly accepted).
 *
 * Optional provider: when an OpenAI-compatible endpoint and key are stored
 * in settings/admin config, the service calls it with cURL. On any missing
 * credential, network failure or non-200 response it falls back to local
 * templates and records source=local — it never fabricates an API result.
 */
final class SuggestionService
{
    /**
     * @param array<string, mixed> $context
     * @return array<int, array<string, mixed>>
     */
    public static function generate(array $context): array
    {
        $items = self::local($context);

        $apiItems = self::tryProvider($context);
        foreach ($apiItems as $item) {
            $items[] = $item;
        }

        return $items;
    }

    /**
     * @param array<string, mixed> $context
     * @return array<int, array<string, mixed>>
     */
    private static function local(array $context): array
    {
        $role = trim((string)($context['role_title'] ?? 'professional'));
        $company = trim((string)($context['company'] ?? ''));
        $skills = array_values(array_filter(array_map(
            static fn($s) => is_array($s) ? ($s['name'] ?? '') : (string)$s,
            (array)($context['skills'] ?? [])
        )));
        $topSkill = $skills[0] ?? 'core tools';
        $secondSkill = $skills[1] ?? 'standard office tools';
        $section = (string)($context['section_type'] ?? 'experience');
        $companyPart = $company !== '' ? ' at ' . $company : '';

        if ($section === 'summary') {
            return [
                [
                    'title' => 'Focused professional summary',
                    'body'  => ucfirst($role) . ' with practical experience' . ($skills ? ' in ' . implode(', ', array_slice($skills, 0, 3)) : '')
                        . '. Known for reliable delivery, clear communication and continuous improvement. '
                        . 'Replace the second sentence with one verified fact (years of experience, main responsibility, or one measured outcome).',
                ],
                [
                    'title' => 'Outcome-oriented summary',
                    'body'  => 'Results-driven ' . strtolower($role) . $companyPart
                        . ' who turns requirements into documented outcomes. Skilled with ' . $topSkill . ' and ' . $secondSkill
                        . '. Add one concrete, true achievement before applying.',
                ],
            ];
        }

        if ($section === 'skills') {
            $rows = [];
            foreach (array_slice($skills, 0, 6) as $i => $skill) {
                $rows[] = [
                    'title' => 'Skill placement: ' . $skill,
                    'body'  => 'List "' . $skill . '" under a category heading (e.g. Tools, Methods, Languages). '
                        . 'Rate your honest level; do not claim advanced mastery without real examples.',
                ];
            }
            if (!$rows) {
                $rows[] = [
                    'title' => 'Add your real skills',
                    'body'  => 'Enter tools, methods and languages you have actually used, separated by commas. '
                        . 'Relevant keywords help ATS parsing; irrelevant keywords hurt credibility.',
                ];
            }
            return $rows;
        }

        // experience bullets — measurable-action templates with verification note.
        $templates = [
            'Led {skill}-based work to deliver {outcome} on schedule, coordinating with internal stakeholders and documenting handovers.',
            'Applied {skill} and {skill2} to streamline a recurring task, reducing manual follow-up and improving consistency of output.',
            'Produced regular reports and summaries using {skill}, helping the team track progress and act on issues early.',
            'Collaborated across teams to complete {focus} initiatives, ensuring requirements were understood and tasks delivered.',
            'Maintained quality and consistency in daily {focus} activities, resolving issues and escalating risks when needed.',
        ];
        $focus = strtolower($role);
        $outcome = 'a defined deliverable';
        $out = [];
        foreach ($templates as $i => $template) {
            $body = strtr($template, [
                '{skill}'   => $topSkill,
                '{skill2}'  => $secondSkill,
                '{focus}'   => $focus,
                '{outcome}' => $outcome,
            ]);
            $body .= ' — Verify this against what you actually did and replace generic phrases with true specifics (dates, scope, your own contribution).';
            $out[] = ['title' => 'Bullet suggestion #' . ($i + 1), 'body' => $body];
        }
        return $out;
    }

    /**
     * @param array<string, mixed> $context
     * @return array<int, array<string, mixed>>
     */
    private static function tryProvider(array $context): array
    {
        $provider = (string)SettingService::get('ai.provider', Config::get('ai.provider', 'local'));
        $apiKey = (string)Config::get('ai.api_key', '');
        $baseUrl = (string)Config::get('ai.base_url', '');
        $model = (string)Config::get('ai.model', '');

        if ($provider === 'local' || $apiKey === '' || $baseUrl === '' || $model === '') {
            return []; // Disabled / not configured: local engine only, no fake success.
        }

        $messages = [
            ['role' => 'system', 'content' => 'You produce concise, factual resume bullet suggestions. Never invent metrics, employers or awards. Mark uncertain achievements clearly as placeholders.'],
            ['role' => 'user', 'content' => json_encode($context, JSON_UNESCAPED_UNICODE)],
        ];

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => rtrim($baseUrl, '/') . '/chat/completions',
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => (int)Config::get('ai.timeout', 15),
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $apiKey,
                'Content-Type: application/json',
            ],
            CURLOPT_POSTFIELDS => json_encode([
                'model' => $model,
                'messages' => $messages,
                'temperature' => 0.4,
                'max_tokens' => 500,
            ]),
        ]);
        $raw = curl_exec($ch);
        $error = curl_error($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false || $status !== 200) {
            self::logFailure($error ?: "HTTP $status");
            return [];
        }
        $decoded = json_decode((string)$raw, true);
        $text = $decoded['choices'][0]['message']['content'] ?? null;
        if (!is_string($text) || trim($text) === '') {
            return [];
        }

        $lines = preg_split('/\r?\n/', $text) ?: [];
        $out = [];
        foreach (array_slice($lines, 0, 5) as $line) {
            $line = trim(ltrim($line, "-•*\t "));
            if ($line === '') {
                continue;
            }
            $out[] = ['title' => 'Provider suggestion', 'body' => $line, 'source' => 'api'];
        }
        return $out;
    }

    private static function logFailure(string $reason): void
    {
        $dir = APP_ROOT . '/storage/logs';
        @file_put_contents(
            $dir . '/ai-provider.log',
            '[' . date('c') . "] provider unavailable: $reason — local suggestions used.\n",
            FILE_APPEND | LOCK_EX
        );
    }
}
