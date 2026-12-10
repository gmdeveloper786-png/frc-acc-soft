<?php

namespace App\Services\Frc;

use App\Models\Branch;
use App\Models\User;
use App\Services\ApprovalAuthorityService;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Throwable;

class BranchSyncService
{
    public function __construct(private FrcApiClient $client, private AuditLogger $audit) {}

    public function sync(): FrcApiResult
    {
        $result = $this->client->getAll($this->client->branchesEndpoint(), perPage: 100);

        if (! $result->successful) {
            $this->audit->log('branches.sync_failed', properties: [
                'state' => $result->state,
                'http_status' => $result->status,
            ]);

            return $result;
        }

        try {
            $rows = $this->rows($result->data);
            $syncedAt = now();
            $created = 0;
            $updated = 0;
            $createdBranchIds = [];

            DB::transaction(function () use ($rows, $syncedAt, &$created, &$updated, &$createdBranchIds): void {
                foreach ($rows as $row) {
                    $branch = Branch::query()->firstOrNew(['frc_branch_id' => (int) $row['id']]);
                    $isNew = ! $branch->exists;
                    if ($isNew) {
                        $created++;
                    } else {
                        $updated++;
                    }

                    $branch->fill([
                        'name' => trim($row['name']),
                        'city' => $this->nullableString($row['city'] ?? null),
                        'address' => $this->nullableString($row['address'] ?? null),
                        'phone' => $this->nullableString($row['phone'] ?? null),
                        'status' => $this->nullableString($row['status'] ?? null),
                        'last_synced_at' => $syncedAt,
                    ])->save();

                    if ($isNew) {
                        $createdBranchIds[] = (int) $branch->id;
                    }
                }

                if ($createdBranchIds !== []) {
                    $directors = User::query()
                        ->where('is_active', true)
                        ->whereHas('roles', fn ($query) => $query->where('approval_authority', ApprovalAuthorityService::DIRECTOR))
                        ->get();

                    foreach ($directors as $director) {
                        $director->branches()->syncWithoutDetaching($createdBranchIds);
                    }
                }
            });

            $summary = ['received' => count($rows), 'created' => $created, 'updated' => $updated];
            if ($createdBranchIds !== []) {
                $summary['director_auto_assigned_branch_ids'] = $createdBranchIds;
            }
            $this->audit->log('branches.synced', properties: $summary);

            return new FrcApiResult(
                true,
                $result->status,
                $summary,
                count($rows).' branches synchronized successfully.',
                FrcApiResult::SyncSuccessful,
            );
        } catch (Throwable) {
            $this->audit->log('branches.sync_failed', properties: [
                'state' => FrcApiResult::InvalidResponse,
                'http_status' => $result->status,
            ]);

            return new FrcApiResult(false, $result->status, null, 'FRC branch response could not be synchronized safely.', FrcApiResult::InvalidResponse);
        }
    }

    /** @return list<array<string, mixed>> */
    private function rows(mixed $data): array
    {
        $rows = is_array($data) ? ($data['data'] ?? $data) : [];

        if (! is_array($rows) || ! array_is_list($rows)) {
            throw new \UnexpectedValueException('Expected a list of branches.');
        }

        $externalIds = [];
        foreach ($rows as $row) {
            if (! is_array($row)
                || ! isset($row['id'], $row['name'])
                || filter_var($row['id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false
                || ! is_string($row['name'])
                || trim($row['name']) === ''
                || mb_strlen($row['name']) > 255
            ) {
                throw new \UnexpectedValueException('Branch row is invalid.');
            }

            $externalId = (int) $row['id'];
            if (isset($externalIds[$externalId])) {
                throw new \UnexpectedValueException('Duplicate branch ID received.');
            }

            $externalIds[$externalId] = true;
        }

        return $rows;
    }

    private function nullableString(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (! is_scalar($value)) {
            throw new \UnexpectedValueException('Expected a scalar branch field.');
        }

        return trim((string) $value);
    }
}
