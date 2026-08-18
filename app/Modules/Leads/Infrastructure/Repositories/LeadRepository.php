<?php

declare(strict_types=1);

namespace App\Modules\Leads\Infrastructure\Repositories;

use App\Core\Support\NepaliPhone;
use App\Enums\LeadStatus;
use App\Models\Lead;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

final class LeadRepository
{
    public function paginate(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Lead::query()
            ->with(['project', 'assignee', 'campaign'])
            ->latest();

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['assigned_to'])) {
            $query->where('assigned_to', $filters['assigned_to']);
        }

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if (! empty($filters['priority'])) {
            $query->where('priority', $filters['priority']);
        }

        if (! empty($filters['source'])) {
            $query->where('source', $filters['source']);
        }

        return $query->paginate($perPage);
    }

    public function find(int $id): ?Lead
    {
        return Lead::query()
            ->with(['project', 'assignee', 'campaign', 'activities', 'notes'])
            ->find($id);
    }

    public function create(array $data): Lead
    {
        return Lead::create($data);
    }

    /**
     * Same phone number in the same tenant means the same person. Facebook Lead
     * Ads, walk-ins and CSV imports routinely produce the same buyer three
     * times; without this the pipeline double-counts and two executives chase
     * one lead.
     */
    public function findByPhone(string $phone, ?int $excludeId = null): ?Lead
    {
        $normalized = NepaliPhone::normalize($phone) ?? trim($phone);

        if ($normalized === '') {
            return null;
        }

        return Lead::query()
            ->where('phone', $normalized)
            ->when($excludeId !== null, fn ($query) => $query->whereKeyNot($excludeId))
            ->latest('id')
            ->first();
    }

    public function update(Lead $lead, array $data): Lead
    {
        $lead->update($data);

        return $lead->fresh();
    }

    public function delete(Lead $lead): bool
    {
        return (bool) $lead->delete();
    }

    public function boardByStatus(): Collection
    {
        return Lead::query()
            ->with(['assignee', 'project'])
            ->orderBy('updated_at', 'desc')
            ->get()
            ->groupBy(fn (Lead $lead): string => $lead->status->value);
    }

    public function moveStatus(Lead $lead, LeadStatus $status): Lead
    {
        $lead->update(['status' => $status]);

        return $lead->fresh();
    }
}
