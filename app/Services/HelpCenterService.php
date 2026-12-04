<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Str;

/**
 * Single-source reader and local search engine for the In-App Help Center,
 * contextual "? Help" topbar button, and Local Smart Help Assistant widget.
 */
class HelpCenterService
{
    /** @return array<string, string> */
    public function categoryLabels(): array
    {
        /** @var array<string, string> $categories */
        $categories = config('help_center.categories', []);

        return $categories;
    }

    /** @return list<array<string, mixed>> */
    public function all(): array
    {
        /** @var list<array<string, mixed>> $articles */
        $articles = config('help_center.articles', []);

        return $articles;
    }

    /** @return array<string, array{summary: string, can_do: string, cannot_do: string}> */
    public function roleProfiles(): array
    {
        /** @var array<string, array{summary: string, can_do: string, cannot_do: string}> $profiles */
        $profiles = config('help_center.role_profiles', []);

        return $profiles;
    }

    /**
     * Group articles by category, optionally filtered to a specific approved role
     * and/or modules that enforce Maker-Checker approval.
     *
     * @return array<string, list<array<string, mixed>>>
     */
    public function groupedByCategory(?string $roleName = null, bool $makerCheckerOnly = false): array
    {
        $grouped = [];
        foreach ($this->categoryLabels() as $key => $label) {
            $grouped[$key] = [];
        }

        foreach ($this->all() as $article) {
            if ($roleName !== null && $roleName !== '' && ! $this->articleMatchesRole($article, $roleName)) {
                continue;
            }
            if ($makerCheckerOnly && ! in_array($article['workflow']['maker_checker'] ?? 'none', ['strict', 'partial'], true)) {
                continue;
            }
            $category = (string) ($article['category'] ?? 'getting-started');
            $grouped[$category][] = $article;
        }

        return array_filter($grouped, static fn (array $items): bool => $items !== []);
    }

    /** @param array<string, mixed> $article */
    public function articleMatchesRole(array $article, string $roleName): bool
    {
        foreach ($article['roles'] ?? [] as $entry) {
            $label = (string) $entry;
            if (str_contains($label, 'All 7 Approved Roles') || strcasecmp($label, $roleName) === 0) {
                return true;
            }
        }

        return false;
    }

    /** @return array<string, mixed>|null */
    public function find(string $slug): ?array
    {
        foreach ($this->all() as $article) {
            if (($article['slug'] ?? null) === $slug) {
                return $article;
            }
        }

        return null;
    }

    /**
     * Resolve the best matching Help Center article for the current request route.
     *
     * @return array<string, mixed>
     */
    public function resolveForRoute(?string $routeName, ?string $transactionType = null, ?string $reportKind = null): array
    {
        if ($routeName === 'transactions.index' || $routeName === 'transactions.create' || $routeName === 'transactions.show') {
            if ($transactionType === 'donation') {
                return $this->find('donations-funds') ?? $this->fallback();
            }
            if ($transactionType === 'vendor_payment') {
                return $this->find('purchasing') ?? $this->fallback();
            }

            return $this->find('receipts-payments') ?? $this->fallback();
        }

        if ($routeName === 'reports.registers' && $reportKind === 'donations') {
            return $this->find('donations-funds') ?? $this->fallback();
        }

        if ($routeName !== null && $routeName !== '') {
            foreach ($this->all() as $article) {
                foreach ($article['route_patterns'] ?? [] as $pattern) {
                    if (Str::is($pattern, $routeName)) {
                        return $article;
                    }
                }
            }
        }

        return $this->fallback();
    }

    /**
     * Local, zero-API, deterministic search across titles, summaries, keywords,
     * FAQs, steps, and rules. Returns strictly permission-checked action links.
     *
     * @return list<array<string, mixed>>
     */
    public function search(string $query, ?User $user = null, int $limit = 6): array
    {
        $clean = trim(mb_strtolower($query));
        if ($clean === '') {
            return [];
        }

        $tokens = array_values(array_filter(
            preg_split('/[\s,?.!\/\-]+/u', $clean) ?: [],
            static fn (string $token): bool => mb_strlen($token) >= 2
        ));

        if ($tokens === []) {
            $tokens = [$clean];
        }

        $scored = [];

        foreach ($this->all() as $article) {
            $score = 0;
            $titleLower = mb_strtolower((string) $article['title']);
            $summaryLower = mb_strtolower((string) $article['summary']);
            $keywordsLower = array_map(static fn (string $k): string => mb_strtolower($k), $article['keywords'] ?? []);

            if (str_contains($titleLower, $clean)) {
                $score += 40;
            }
            if (str_contains($summaryLower, $clean)) {
                $score += 20;
            }

            foreach ($keywordsLower as $kw) {
                if ($kw === $clean) {
                    $score += 45;
                } elseif (str_contains($kw, $clean) || str_contains($clean, $kw)) {
                    $score += 20;
                }
            }

            $bestFaq = null;
            $bestFaqScore = 0;
            foreach ($article['faqs'] ?? [] as $faq) {
                $faqQ = mb_strtolower((string) ($faq['q'] ?? ''));
                $faqA = mb_strtolower((string) ($faq['a'] ?? ''));
                $faqScore = 0;
                if (str_contains($faqQ, $clean)) {
                    $faqScore += 35;
                }
                foreach ($tokens as $token) {
                    if (str_contains($faqQ, $token)) {
                        $faqScore += 10;
                    }
                    if (str_contains($faqA, $token)) {
                        $faqScore += 4;
                    }
                }
                if ($faqScore > $bestFaqScore) {
                    $bestFaqScore = $faqScore;
                    $bestFaq = $faq;
                }
            }
            $score += $bestFaqScore;

            $stepsText = mb_strtolower(implode(' ', $article['steps'] ?? []));
            $rulesText = mb_strtolower(implode(' ', $article['rules'] ?? []));
            $workflow = $article['workflow'] ?? [];
            $workflowText = mb_strtolower(implode(' ', array_filter([
                (string) ($workflow['badge'] ?? ''),
                (string) ($workflow['maker'] ?? ''),
                (string) ($workflow['checker'] ?? ''),
                (string) ($workflow['note'] ?? ''),
                implode(' ', array_map(static fn (array $s): string => ($s['label'] ?? '').' '.($s['actor'] ?? ''), $workflow['stages'] ?? [])),
            ])));

            $matchedScreen = null;
            $bestScreenScore = 0;
            foreach ($article['screens'] ?? [] as $screen) {
                $screenName = mb_strtolower((string) ($screen['name'] ?? ''));
                $screenDesc = mb_strtolower((string) ($screen['description'] ?? ''));
                $screenScore = 0;
                if (str_contains($screenName, $clean)) {
                    $screenScore += 45;
                } elseif (str_contains($screenDesc, $clean)) {
                    $screenScore += 20;
                }
                foreach ($tokens as $token) {
                    if (str_contains($screenName, $token)) {
                        $screenScore += 12;
                    }
                    if (str_contains($screenDesc, $token)) {
                        $screenScore += 4;
                    }
                }
                if ($screenScore > $bestScreenScore) {
                    $bestScreenScore = $screenScore;
                    $matchedScreen = $screen;
                }
            }
            $score += $bestScreenScore;

            foreach ($tokens as $token) {
                if (str_contains($titleLower, $token)) {
                    $score += 12;
                }
                if (str_contains($summaryLower, $token)) {
                    $score += 6;
                }
                foreach ($keywordsLower as $kw) {
                    if ($kw === $token) {
                        $score += 14;
                    } elseif (str_contains($kw, $token)) {
                        $score += 7;
                    }
                }
                if (str_contains($stepsText, $token)) {
                    $score += 4;
                }
                if (str_contains($rulesText, $token)) {
                    $score += 5;
                }
                if (str_contains($workflowText, $token)) {
                    $score += 6;
                }
            }

            if ($score > 0) {
                $screenOpenUrl = null;
                if ($matchedScreen !== null && ! empty($matchedScreen['route'])) {
                    $screenPerm = $matchedScreen['permission'] ?? null;
                    if (! is_string($screenPerm) || $screenPerm === '' || ($user !== null && $user->can($screenPerm))) {
                        $screenOpenUrl = route($matchedScreen['route'], $matchedScreen['route_params'] ?? []);
                    }
                }

                $scored[] = [
                    'score' => $score,
                    'slug' => $article['slug'],
                    'title' => $article['title'],
                    'category' => $this->categoryLabels()[$article['category']] ?? $article['category'],
                    'summary' => $article['summary'],
                    'answer' => $bestFaq['a'] ?? ($matchedScreen['description'] ?? ($article['steps'][0] ?? $article['summary'])),
                    'matched_question' => $bestFaq['q'] ?? ($matchedScreen ? $matchedScreen['name'] : null),
                    'help_url' => route('help.show', $article['slug']),
                    'open_url' => $screenOpenUrl ?? $this->permittedPrimaryUrl($article, $user),
                ];
            }
        }

        usort($scored, static fn (array $a, array $b): int => $b['score'] <=> $a['score']);

        return array_slice($scored, 0, $limit);
    }

    /**
     * Build direct module URL only if the authenticated user has the required permission.
     *
     * @param  array<string, mixed>  $article
     */
    public function permittedPrimaryUrl(array $article, ?User $user): ?string
    {
        $routeName = $article['primary_route'] ?? null;
        if (! is_string($routeName) || $routeName === '') {
            return null;
        }

        $permission = $article['required_permission'] ?? null;
        if (is_string($permission) && $permission !== '' && ($user === null || ! $user->can($permission))) {
            return null;
        }

        return route($routeName, $article['primary_route_params'] ?? []);
    }

    /**
     * Contextual starter questions for the floating Local Help Assistant widget.
     *
     * @return list<string>
     */
    public function quickSuggestions(?string $contextSlug = null): array
    {
        $article = $contextSlug ? $this->find($contextSlug) : null;
        $suggestions = [];

        if ($article !== null) {
            foreach ($article['faqs'] ?? [] as $faq) {
                if (! empty($faq['q'])) {
                    $suggestions[] = (string) $faq['q'];
                }
            }
        }

        $defaults = [
            'Posted journal mein galti ho jaye to kaise theek karein?',
            'PKR 150,000 se zyada ka payment kaun approve kar sakta hai?',
            'FY 2026 Close year button kyun hidden hai?',
            'Cash Flow Classification kaun edit kar sakta hai?',
        ];

        foreach ($defaults as $q) {
            if (count($suggestions) >= 4) {
                break;
            }
            if (! in_array($q, $suggestions, true)) {
                $suggestions[] = $q;
            }
        }

        return $suggestions;
    }

    /** @return array<string, mixed> */
    private function fallback(): array
    {
        return $this->find('getting-started') ?? ($this->all()[0] ?? [
            'slug' => 'getting-started',
            'category' => 'getting-started',
            'title' => 'Getting Started',
            'summary' => 'FRC Accounting Software guide.',
            'steps' => [],
            'rules' => [],
            'faqs' => [],
        ]);
    }
}
