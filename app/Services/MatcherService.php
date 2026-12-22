<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Local keyword-overlap matcher between a job description and the resume
 * facts (title, summary, skills). Score is an overlap indicator, NOT an
 * official ATS ranking; the UI labels it accordingly.
 */
final class MatcherService
{
    private const STOP_WORDS = [
        'and', 'the', 'you', 'your', 'our', 'ours', 'we', 'a', 'an', 'to', 'of', 'for',
        'with', 'in', 'on', 'or', 'as', 'is', 'are', 'will', 'be', 'at', 'by', 'from',
        'that', 'this', 'have', 'has', 'not', 'must', 'should', 'work', 'team', 'role',
        'job', 'candidate', 'opportunity', 'experience', 'years', 'within', 'us', 'who',
        'what', 'when', 'they', 'their', 'its', 'can', 'ability', 'strong', 'plus',
    ];

    private const ATS_KEYWORDS = [
        'communication', 'leadership', 'management', 'teamwork', 'problem solving',
        'analytical', 'english', 'excel', 'sql', 'python', 'project management',
        'customer service', 'agile', 'scrum', 'data analysis', 'marketing', 'sales',
        'budgeting', 'time management', 'adaptability', 'attention to detail',
        'stakeholder', 'automation', 'reporting', 'training', 'research', 'planning',
        'coordination', 'design', 'optimization', 'negotiation', 'writing', 'scheduling',
    ];

    /**
     * @param array<string, mixed> $resumeData
     * @return array{score:int, matched:array<int,string>, missing:array<int,string>, jd_terms:int}
     */
    public static function score(string $jobDescription, array $resumeData): array
    {
        $jdTerms = self::terms($jobDescription);

        $skillNames = [];
        foreach ((array)($resumeData['skills'] ?? []) as $skill) {
            $skillNames[] = is_array($skill) ? (string)($skill['name'] ?? '') : (string)$skill;
        }
        $resumeText = implode(' ', array_filter([
            (string)($resumeData['job_title'] ?? ''),
            (string)($resumeData['summary'] ?? ''),
            implode(' ', $skillNames),
        ]));
        $resumeTerms = array_fill_keys(self::terms($resumeText), true);

        $matched = [];
        foreach ($jdTerms as $term) {
            if (isset($resumeTerms[$term])) {
                $matched[] = $term;
            }
        }
        $matched = array_values(array_unique($matched));

        $termCount = max(1, count($jdTerms));
        $score = (int)round(min(100, count($matched) / $termCount * 100));

        $missing = [];
        $jdLower = mb_strtolower($jobDescription);
        foreach (self::ATS_KEYWORDS as $keyword) {
            if (mb_strpos($jdLower, $keyword) !== false && !isset($resumeTerms[$keyword])) {
                $missing[] = $keyword;
            }
        }

        return [
            'score'     => $score,
            'matched'   => $matched,
            'missing'   => array_values(array_slice($missing, 0, 12)),
            'jd_terms'  => $termCount,
        ];
    }

    /** @return array<int, string> */
    private static function terms(string $text): array
    {
        $text = mb_strtolower($text);
        $text = preg_replace('/[^a-z0-9\s\-\/]/u', ' ', $text) ?? '';
        $words = preg_split('/[\s\-\/]+/', $text) ?: [];
        $out = [];
        foreach ($words as $word) {
            $word = trim($word);
            if (mb_strlen($word) >= 3 && !in_array($word, self::STOP_WORDS, true)) {
                $out[] = $word;
            }
        }
        return array_values(array_unique($out));
    }
}
