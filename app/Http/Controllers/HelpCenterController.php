<?php

namespace App\Http\Controllers;

use App\Services\HelpCenterService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HelpCenterController extends Controller
{
    public function __construct(private HelpCenterService $help) {}

    public function index(Request $request): View
    {
        $query = trim((string) $request->query('q', ''));
        $roleProfiles = $this->help->roleProfiles();
        $requestedRole = trim((string) $request->query('role', ''));
        $selectedRole = array_key_exists($requestedRole, $roleProfiles) ? $requestedRole : null;
        $makerCheckerOnly = $request->boolean('maker_checker');
        $userPrimaryRole = $request->user()?->roles->first()?->name;
        $results = $query !== '' ? $this->help->search($query, $request->user(), 15) : [];

        return view('help.index', [
            'categories' => $this->help->categoryLabels(),
            'grouped' => $this->help->groupedByCategory($selectedRole, $makerCheckerOnly),
            'allGrouped' => $this->help->groupedByCategory(),
            'query' => $query,
            'results' => $results,
            'roleProfiles' => $roleProfiles,
            'selectedRole' => $selectedRole,
            'selectedRoleProfile' => $selectedRole !== null ? $roleProfiles[$selectedRole] : null,
            'makerCheckerOnly' => $makerCheckerOnly,
            'userPrimaryRole' => $userPrimaryRole,
            'helpService' => $this->help,
        ]);
    }

    public function show(Request $request, string $slug): View
    {
        $article = $this->help->find($slug);
        abort_if($article === null, 404);

        $categories = $this->help->categoryLabels();
        $relatedModules = [];
        foreach ($article['related'] ?? [] as $item) {
            $target = isset($item['slug']) ? $this->help->find((string) $item['slug']) : null;
            if ($target !== null) {
                $relatedModules[] = [
                    'slug' => $target['slug'],
                    'title' => $target['title'],
                    'category' => $categories[$target['category']] ?? $target['category'],
                    'relation' => (string) ($item['relation'] ?? $target['summary']),
                ];
            }
        }

        return view('help.show', [
            'article' => $article,
            'categories' => $categories,
            'grouped' => $this->help->groupedByCategory(),
            'openUrl' => $this->help->permittedPrimaryUrl($article, $request->user()),
            'relatedModules' => $relatedModules,
        ]);
    }

    public function search(Request $request): JsonResponse
    {
        $query = trim((string) $request->query('q', ''));
        $results = $this->help->search($query, $request->user(), 6);

        return response()->json([
            'query' => $query,
            'count' => count($results),
            'results' => $results,
        ]);
    }
}
