<?php

namespace App\Domain\Clients;

use App\Domain\Audit\AuditLogger;
use App\Models\Client;
use App\Models\CorporateClient;
use App\Models\CorporateRepresentative;
use App\Models\IndividualBorrower;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ClientService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function maskIdentifier(?string $raw): ?string
    {
        if ($raw === null || trim($raw) === '') {
            return null;
        }

        $clean = trim($raw);
        $len = strlen($clean);
        if ($len <= 4) {
            return str_repeat('*', $len);
        }

        return str_repeat('*', $len - 4).substr($clean, -4);
    }

    public function hashIdentifier(?string $raw): ?string
    {
        if ($raw === null || trim($raw) === '') {
            return null;
        }

        return hash('sha256', strtoupper(preg_replace('/\s+/', '', trim($raw)) ?? ''));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createClient(array $data, User $actor): Client
    {
        return DB::transaction(function () use ($data, $actor): Client {
            $clientType = $data['client_type'];
            $displayName = $clientType === 'corporate'
                ? trim((string) ($data['registered_name'] ?? $data['display_name']))
                : trim(implode(' ', array_filter([
                    $data['first_name'] ?? '',
                    $data['middle_name'] ?? '',
                    $data['last_name'] ?? '',
                    $data['suffix'] ?? '',
                ])));

            $idHash = $this->hashIdentifier($data['id_number'] ?? null);
            $regHash = $this->hashIdentifier($data['registration_number'] ?? null);

            $potentialDuplicateId = null;
            if ($idHash) {
                $potentialDuplicateId = IndividualBorrower::query()
                    ->where('id_number_hash', $idHash)
                    ->value('client_id');
            }
            if (! $potentialDuplicateId && $regHash) {
                $potentialDuplicateId = CorporateClient::query()
                    ->where('registration_number_hash', $regHash)
                    ->value('client_id');
            }
            if (! $potentialDuplicateId) {
                $potentialDuplicateId = Client::query()
                    ->where('display_name', $displayName)
                    ->where('client_type', $clientType)
                    ->value('id');
            }

            $client = Client::query()->create([
                'client_type' => $clientType,
                'display_name' => $displayName,
                'email' => $data['email'] ?? null,
                'phone' => $data['phone'] ?? null,
                'status' => 'active',
                'assigned_cro_id' => $data['assigned_cro_id'] ?? $actor->id,
                'assigned_department_id' => $data['assigned_department_id'] ?? null,
                'duplicate_review_status' => $potentialDuplicateId ? 'pending_review' : 'none',
                'duplicate_of_client_id' => $potentialDuplicateId,
                'created_by' => $actor->id,
            ]);

            if ($clientType === 'individual') {
                IndividualBorrower::query()->create([
                    'client_id' => $client->id,
                    'first_name' => $data['first_name'],
                    'middle_name' => $data['middle_name'] ?? null,
                    'last_name' => $data['last_name'],
                    'suffix' => $data['suffix'] ?? null,
                    'date_of_birth' => $data['date_of_birth'] ?? null,
                    'nationality' => $data['nationality'] ?? null,
                    'civil_status' => $data['civil_status'] ?? null,
                    'residential_address' => $data['residential_address'] ?? null,
                    'employment_status' => $data['employment_status'] ?? null,
                    'employer_name' => $data['employer_name'] ?? null,
                    'occupation' => $data['occupation'] ?? null,
                    'monthly_income' => $data['monthly_income'] ?? null,
                    'id_type' => $data['id_type'] ?? null,
                    'id_number_masked' => $this->maskIdentifier($data['id_number'] ?? null),
                    'id_number_hash' => $idHash,
                    'authorized_contact_name' => $data['authorized_contact_name'] ?? null,
                    'authorized_contact_phone' => $data['authorized_contact_phone'] ?? null,
                    'existing_lending_relationship' => (bool) ($data['existing_lending_relationship'] ?? false),
                ]);
            } else {
                $corp = CorporateClient::query()->create([
                    'client_id' => $client->id,
                    'registered_name' => $data['registered_name'],
                    'trade_name' => $data['trade_name'] ?? null,
                    'registration_number_masked' => $this->maskIdentifier($data['registration_number'] ?? null),
                    'registration_number_hash' => $regHash,
                    'business_type' => $data['business_type'] ?? null,
                    'industry_code' => $data['industry_code'] ?? null,
                    'business_address' => $data['business_address'] ?? null,
                    'years_in_operation' => $data['years_in_operation'] ?? null,
                    'business_activities' => $data['business_activities'] ?? null,
                    'existing_lending_relationship' => (bool) ($data['existing_lending_relationship'] ?? false),
                ]);

                foreach (($data['representatives'] ?? []) as $rep) {
                    if (! empty($rep['full_name'])) {
                        CorporateRepresentative::query()->create([
                            'corporate_client_id' => $corp->id,
                            'full_name' => $rep['full_name'],
                            'role_type' => $rep['role_type'] ?? 'authorized_representative',
                            'ownership_percent' => $rep['ownership_percent'] ?? null,
                            'email' => $rep['email'] ?? null,
                            'phone' => $rep['phone'] ?? null,
                            'is_primary_contact' => (bool) ($rep['is_primary_contact'] ?? false),
                        ]);
                    }
                }
            }

            $this->auditLogger->log(
                action: 'client.created',
                resourceType: Client::class,
                resourceId: $client->id,
                previousValues: null,
                newValues: [
                    'client_code' => $client->client_code,
                    'client_type' => $client->client_type,
                    'duplicate_review_status' => $client->duplicate_review_status,
                ],
                actor: $actor,
            );

            return $client->fresh(['individualBorrower', 'corporateClient.representatives']);
        });
    }

    public function reviewDuplicate(Client $client, string $decision, ?int $duplicateOfId, User $actor): Client
    {
        return DB::transaction(function () use ($client, $decision, $duplicateOfId, $actor): Client {
            $prev = ['duplicate_review_status' => $client->duplicate_review_status];

            $client->update([
                'duplicate_review_status' => $decision,
                'duplicate_of_client_id' => $decision === 'confirmed_unique' ? null : ($duplicateOfId ?? $client->duplicate_of_client_id),
                'status' => $decision === 'merged' ? 'inactive' : $client->status,
            ]);

            $this->auditLogger->log(
                action: 'client.duplicate_reviewed',
                resourceType: Client::class,
                resourceId: $client->id,
                previousValues: $prev,
                newValues: ['duplicate_review_status' => $decision],
                actor: $actor,
            );

            return $client->fresh();
        });
    }
}
