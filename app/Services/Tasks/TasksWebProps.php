<?php

namespace App\Services\Tasks;

use App\Actions\Inventory\ListInventoryLocations;
use App\Actions\Tasks\ListLinkableTaskDocuments;
use App\Enums\Tasks\TaskCategory;
use App\Http\Resources\Households\HouseholdMemberResource;
use App\Models\Contact;
use App\Models\Household;
use App\Models\HouseholdMember;
use App\Models\Incident;
use App\Models\Task;
use App\Models\TaskTemplate;
use App\Models\User;
use App\Services\Inventory\InventoryWebProps;
use App\Support\HouseholdAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Builds shared Inertia layout, selector and breadcrumb props for task pages.
 */
final class TasksWebProps
{
    /**
     * @param  list<array{title: string, href?: string|null}>  $extra
     * @return list<array{title: string, href: string|null}>
     */
    public function breadcrumbs(Household $household, array $extra = []): array
    {
        $crumbs = [[
            'title' => 'Tareas',
            'href' => route('households.tasks.index', $household),
        ]];
        foreach ($extra as $crumb) {
            $crumbs[] = [
                'title' => (string) $crumb['title'],
                'href' => isset($crumb['href']) ? (string) $crumb['href'] : null,
            ];
        }

        return $crumbs;
    }

    /**
     * Shared page layout props: household, enabled modules, permissions and breadcrumbs.
     *
     * @param  list<array{title: string, href: string|null}>  $breadcrumbs
     * @return array<string, mixed>
     */
    public function layout(Household $household, User $user, array $breadcrumbs): array
    {
        $access = app(HouseholdAccess::class);
        $enabledModules = $household->modules()
            ->where('enabled', true)
            ->pluck('module')
            ->map(fn (mixed $module): string => (string) $module)
            ->values()
            ->all();
        $read = $access->allows($user, $household, 'tasks');
        $write = $access->allows($user, $household, 'tasks', true);
        $admin = $access->manages($user, $household);

        return [
            'household' => [
                'id' => $household->id,
                'name' => $household->name,
                'enabled_modules' => $enabledModules,
            ],
            'enabled_modules' => $enabledModules,
            'breadcrumbs' => $breadcrumbs,
            'permissions' => [
                'read' => $read,
                'write' => $write,
                'admin' => $admin,
            ],
            'can' => [
                'read' => $read,
                'write' => $write,
                'manage' => $admin,
            ],
        ];
    }

    /** @return array{id: string, name: string} */
    public function household(Household $household): array
    {
        return ['id' => $household->id, 'name' => $household->name];
    }

    /** @return list<string> */
    public function categories(): array
    {
        return array_map(static fn (TaskCategory $category): string => $category->value, TaskCategory::cases());
    }

    /**
     * Suggested optional blocks per category, matching the Stitch unified form copy.
     *
     * @return array<string, array{text: string, blocks: list<string>}>
     */
    public function categorySuggestions(): array
    {
        return [
            'cleaning' => ['text' => 'Recurrencia, Rotaciones y Recordatorios', 'blocks' => ['rec', 'rot', 'rem']],
            'organization' => ['text' => 'Checklist e instrucciones y Equipo y ubicación', 'blocks' => ['chk', 'eq']],
            'garden' => ['text' => 'Recurrencia, Materiales y consumibles y Recordatorios', 'blocks' => ['rec', 'mat', 'rem']],
            'pets' => ['text' => 'Recurrencia, Rotaciones y Recordatorios', 'blocks' => ['rec', 'rot', 'rem']],
            'maintenance' => ['text' => 'Checklist, Equipo y ubicación, Mantenimiento, Materiales, Profesional y Economía', 'blocks' => ['chk', 'eq', 'maint', 'mat', 'pro', 'eco']],
            'repairs' => ['text' => 'Equipo y ubicación, Materiales, Profesional, Economía y Documentación', 'blocks' => ['eq', 'mat', 'pro', 'eco', 'docs']],
            'administration' => ['text' => 'Información económica, Documentación y Recordatorios', 'blocks' => ['eco', 'docs', 'rem']],
        ];
    }

    /**
     * Household members selector.
     *
     * @return list<array<string, mixed>>
     */
    public function members(Household $household, Request $request): array
    {
        $members = HouseholdMember::query()
            ->where('household_id', $household->id)
            ->with('user')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        return array_values(HouseholdMemberResource::collection($members)->resolve($request));
    }

    /**
     * Household/visible contacts selector for professionals and appointments.
     *
     * @return list<array{id: string, name: string, type: string|null, email: string|null, phone: string|null}>
     */
    public function contacts(Household $household, User $user): array
    {
        $contacts = Contact::query()
            ->where(function ($query) use ($household, $user): void {
                $query->where('household_id', $household->id)
                    ->orWhere('user_id', $user->id);
            })
            ->select('contacts.*')
            ->addSelect([
                'primary_email' => DB::table('contact_emails')
                    ->join('contact_records', 'contact_records.id', '=', 'contact_emails.contact_record_id')
                    ->whereColumn('contact_records.contact_id', 'contacts.id')
                    ->whereNull('contact_records.remote_deleted_at')
                    ->select('contact_emails.value')
                    ->orderByDesc('contact_emails.preferred')
                    ->orderBy('contact_emails.id')
                    ->limit(1),
                'primary_phone' => DB::table('contact_phones')
                    ->join('contact_records', 'contact_records.id', '=', 'contact_phones.contact_record_id')
                    ->whereColumn('contact_records.contact_id', 'contacts.id')
                    ->whereNull('contact_records.remote_deleted_at')
                    ->select('contact_phones.value')
                    ->orderByDesc('contact_phones.preferred')
                    ->orderBy('contact_phones.id')
                    ->limit(1),
            ])
            ->orderBy('display_name')
            ->get();

        return array_values($contacts->map(static fn (Contact $contact): array => [
            'id' => $contact->id,
            'name' => $contact->display_name,
            'type' => $contact->type,
            'email' => is_string($contact->getAttribute('primary_email')) ? (string) $contact->getAttribute('primary_email') : null,
            'phone' => is_string($contact->getAttribute('primary_phone')) ? (string) $contact->getAttribute('primary_phone') : null,
        ])->all());
    }

    /**
     * Hierarchical inventory locations flattened with breadcrumbs.
     *
     * @return list<array<string, mixed>>
     */
    public function locations(Household $household, User $user, Request $request): array
    {
        $tree = app(ListInventoryLocations::class)->execute($household, $user);

        return app(InventoryWebProps::class)->flatLocations($tree, $request);
    }

    /** @return list<array<string, mixed>> */
    public function inventoryItems(Household $household, ?string $search = null): array
    {
        return app(TaskMaterialAvailability::class)->inventoryOptions($household, $search);
    }

    /**
     * Open incidents available for linking.
     *
     * @return list<array{id: string, number: string, title: string, severity: string, operational_status: string}>
     */
    public function openIncidents(Household $household): array
    {
        return array_values(Incident::query()
            ->where('household_id', $household->id)
            ->where('status', 'open')
            ->orderByDesc('detected_on')
            ->orderByDesc('id')
            ->get()
            ->map(static fn (Incident $incident): array => [
                'id' => $incident->id,
                'number' => $incident->number,
                'title' => $incident->title,
                'severity' => $incident->severity->value,
                'operational_status' => $incident->operational_status->value,
            ])->all());
    }

    /** @return list<array<string, mixed>> */
    public function linkableTasks(Household $household, ?Incident $incident = null): array
    {
        $linkedIds = $incident?->tasks()->pluck('tasks.id')->all() ?? [];

        return array_values(Task::query()
            ->where('household_id', $household->id)
            ->whereNotIn('state', ['archived', 'cancelled'])
            ->when($linkedIds !== [], fn ($query) => $query->whereNotIn('id', $linkedIds))
            ->orderBy('title')
            ->get()
            ->map(static fn (Task $task): array => [
                'id' => $task->id,
                'title' => $task->title,
                'kind' => $task->kind->value,
                'state' => $task->state->value,
                'priority' => $task->priority->value,
                'maintenance_type' => $task->maintenance_type?->value,
                'due_date' => $task->due_date?->toDateString(),
            ])->all());
    }

    /** @return list<array{id: string, name: string, category: string|null}> */
    public function templates(Household $household): array
    {
        return array_values(TaskTemplate::query()
            ->where('household_id', $household->id)
            ->orderBy('name')
            ->get()
            ->map(static fn (TaskTemplate $template): array => [
                'id' => $template->id,
                'name' => $template->name,
                'category' => $template->category?->value,
            ])->all());
    }

    /** @return list<array<string, mixed>> */
    public function linkableDocuments(Household $household, User $user): array
    {
        return app(ListLinkableTaskDocuments::class)->execute($household, $user);
    }

    /** @return list<array<string, mixed>> */
    public function economicTransactions(Household $household, User $user): array
    {
        return app(InventoryWebProps::class)->economicTransactions($household, $user);
    }

    /**
     * Selectors shared by task create/edit, incident forms and template preview.
     *
     * @return array<string, mixed>
     */
    public function formOptions(Household $household, User $user, Request $request, bool $withDocuments = false): array
    {
        $options = [
            'members' => $this->members($household, $request),
            'categories' => $this->categories(),
            'category_suggestions' => $this->categorySuggestions(),
            'inventory_items' => $this->inventoryItems($household),
            'locations' => $this->locations($household, $user, $request),
            'contacts' => $this->contacts($household, $user),
            'open_incidents' => $this->openIncidents($household),
            'templates' => $this->templates($household),
        ];

        if ($withDocuments) {
            $options['linkable_documents'] = $this->linkableDocuments($household, $user);
            $options['economic_transactions'] = $this->economicTransactions($household, $user);
        }

        return $options;
    }

    /**
     * Sanitized query-string prefill values (for example inventory_item_id from inventory).
     *
     * @return array<string, string>
     */
    public function prefill(Request $request): array
    {
        $allowed = [
            'inventory_item_id', 'location_id', 'incident_id', 'template_id',
            'due_date', 'kind', 'category', 'chip', 'search',
        ];
        $prefill = [];
        foreach ($allowed as $key) {
            $value = $request->query($key);
            if (is_string($value) && trim($value) !== '') {
                $prefill[$key] = trim($value);
            }
        }

        return $prefill;
    }

    /** @return array<string, mixed> */
    public function hubFilters(Request $request): array
    {
        return [
            'chip' => $this->stringOrDefault($request->query('chip'), 'all'),
            'search' => trim((string) $request->query('search', '')),
            'category' => $this->stringOrNull($request->query('category')),
            'assigned_member_id' => $this->stringOrNull($request->query('assigned_member_id', $request->query('responsible_member_id'))),
            'view' => $this->stringOrDefault($request->query('view'), 'list'),
        ];
    }

    /** @return array<string, mixed> */
    public function calendarFilters(Request $request): array
    {
        return [
            'type' => $this->stringOrDefault($request->query('type'), 'all'),
            'category' => $this->stringOrNull($request->query('category')),
            'assigned_member_id' => $this->stringOrNull($request->query('assigned_member_id')),
        ];
    }

    public function stringOrNull(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }

    public function stringOrDefault(mixed $value, string $default): string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : $default;
    }

    public function dateOrToday(mixed $value): Carbon
    {
        if (is_string($value) && trim($value) !== '') {
            try {
                return Carbon::parse($value)->startOfDay();
            } catch (\Throwable) {
                return Carbon::today();
            }
        }

        return Carbon::today();
    }
}
