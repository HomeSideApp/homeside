<?php

namespace Tests\Feature\Tasks;

use App\Http\Requests\Tasks\CreateIncidentRequest;
use App\Http\Requests\Tasks\CreateTasksFromTemplateRequest;
use App\Http\Requests\Tasks\FinalizeTaskRequest;
use App\Http\Requests\Tasks\ReassignTaskRequest;
use App\Http\Requests\Tasks\RescheduleTaskRequest;
use App\Http\Requests\Tasks\ResolveIncidentRequest;
use App\Http\Requests\Tasks\SaveTaskTemplateRequest;
use App\Http\Requests\Tasks\StoreTaskCommentRequest;
use App\Http\Requests\Tasks\StoreTaskRequest;
use App\Http\Requests\Tasks\UpdateTaskRequest;
use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Tests\Feature\Tasks\Concerns\InteractsWithTasks;
use Tests\TestCase;

class TaskRequestValidationTest extends TestCase
{
    use InteractsWithTasks, RefreshDatabase;

    public function test_store_task_request_rules_validate_unified_payload_and_after_hooks(): void
    {
        [$household, $user, $member] = $this->makeTasksHousehold();
        [$otherHousehold, , $foreignMember] = $this->makeTasksHousehold();
        $item = $this->makeInventoryItem($household);
        $location = $this->makeInventoryLocation($household);

        $valid = [
            'kind' => 'maintenance',
            'title' => 'Revisar caldera',
            'description' => 'Preventiva',
            'category' => 'maintenance',
            'priority' => 'high',
            'due_date' => '2026-12-28',
            'due_time' => '09:30',
            'assigned_member_id' => $member->id,
            'estimated_minutes' => 45,
            'execution_mode' => 'sequential',
            'recurrence' => [
                'mode' => 'fixed_calendar',
                'frequency' => 'weekly',
                'interval' => 2,
                'starts_at' => '2026-12-28',
                'weekdays' => [1, 3],
                'ends_at' => '2027-03-01',
            ],
            'rotation' => ['member_ids' => [$member->id]],
            'checklist_steps' => [
                ['title' => 'Comprobar presión', 'instructions' => '1,2-1,5 bar', 'assigned_member_id' => $member->id, 'estimated_minutes' => 10, 'is_required' => true],
            ],
            'inventory_item_id' => $item->id,
            'location_id' => $location->id,
            'maintenance_type' => 'preventive',
            'expected_measurement_label' => 'Presión',
            'expected_measurement_value' => '1,4',
            'expected_measurement_unit' => 'bar',
            'measurement_mandatory' => true,
            'materials' => [
                ['inventory_item_id' => $item->id, 'name' => 'Junta tórica', 'quantity' => 2, 'unit' => 'unit', 'cost_minor' => 450, 'currency' => 'EUR'],
            ],
            'linked_documents' => [
                ['linked_document_type' => 'economic_document', 'linked_document_id' => '00000000-0000-0000-0000-000000000001', 'kind' => 'invoice'],
            ],
            'reminder_rules' => [
                ['offset_minutes' => 60, 'recipient_member_ids' => [$member->id]],
                ['remind_at' => '2026-12-27 18:00:00', 'recipient_member_ids' => [$member->id]],
            ],
            'budget_minor' => 12000,
            'material_cost_minor' => 1450,
            'currency' => 'EUR',
            'new_expense' => ['title' => 'Gasto', 'amount_minor' => 5000, 'currency' => 'EUR'],
            'save_as_template' => true,
            'template_name' => 'Plantilla caldera',
        ];

        $this->assertRulesPass(StoreTaskRequest::class, $user, $household, $valid);

        $invalidCases = [
            'title' => array_merge($valid, ['title' => '']),
            'assigned_member_id' => array_merge($valid, ['assigned_member_id' => $foreignMember->id]),
            'kind' => array_merge($valid, ['kind' => 'unknown']),
            'checklist_steps.0.title' => array_merge($valid, ['checklist_steps' => [['instructions' => 'Sin título']]]),
            'materials.0.name' => array_merge($valid, ['materials' => [['quantity' => 1]]]),
            'reminder_rules.0.offset_minutes' => array_merge($valid, ['reminder_rules' => [['offset_minutes' => 7, 'recipient_member_ids' => [$member->id]]]]),
            'reminder_rules.0' => array_merge($valid, ['reminder_rules' => [['recipient_member_ids' => [$member->id]]]]),
            'economic_transaction_id' => array_merge($valid, [
                'economic_transaction_id' => '00000000-0000-0000-0000-000000000001',
                'new_expense' => ['title' => 'Gasto', 'amount_minor' => 5000],
            ]),
        ];

        foreach ($invalidCases as $field => $payload) {
            $errors = $this->validateRequest(StoreTaskRequest::class, $user, $household, $payload);
            $this->assertArrayHasKey($field, $errors, 'Expected validation error on '.$field);
        }

        $task = Task::factory()->forHousehold($household)->create();
        $updateValid = array_merge($valid, ['title' => 'Revisar caldera editada']);
        $this->assertRulesPass(UpdateTaskRequest::class, $user, $household, $updateValid, $task);
        $updateErrors = $this->validateRequest(UpdateTaskRequest::class, $user, $household, ['title' => ''], $task);
        $this->assertArrayHasKey('title', $updateErrors);
    }

    public function test_other_task_requests_expose_shared_validation_rules(): void
    {
        [$household, $user, $member] = $this->makeTasksHousehold();
        $item = $this->makeInventoryItem($household);
        $task = Task::factory()->forHousehold($household)->create();

        $this->assertRulesPass(FinalizeTaskRequest::class, $user, $household, [
            'occurrence_id' => '00000000-0000-0000-0000-000000000001',
            'completed_at' => '2026-12-25 11:00:00',
            'completed_by_member_id' => $member->id,
            'real_duration_minutes' => 55,
            'result' => 'correct',
            'measurements' => ['Presión' => '1,4 bar'],
            'materials' => [['inventory_item_id' => $item->id, 'name' => 'Filtro', 'quantity' => 2, 'unit' => 'unit']],
            'new_expense' => ['title' => 'Revisión', 'amount_minor' => 9200, 'currency' => 'EUR'],
            'create_follow_up' => true,
            'follow_up_due_date' => '2026-12-26',
        ], $task);
        $this->assertArrayHasKey('result', $this->validateRequest(FinalizeTaskRequest::class, $user, $household, [
            'occurrence_id' => '00000000-0000-0000-0000-000000000001',
            'completed_at' => '2026-12-25 11:00:00',
            'completed_by_member_id' => $member->id,
            'real_duration_minutes' => 55,
            'result' => 'invalid',
        ], $task));

        $this->assertRulesPass(CreateIncidentRequest::class, $user, $household, [
            'title' => 'Presión irregular',
            'detected_on' => '2026-12-22',
            'severity' => 'high',
            'operational_status' => 'partial',
            'inventory_item_id' => $item->id,
            'create_corrective_task' => true,
            'corrective_task' => ['title' => 'Purgar radiadores', 'priority' => 'high'],
        ]);
        $this->assertArrayHasKey('severity', $this->validateRequest(CreateIncidentRequest::class, $user, $household, [
            'title' => 'Presión irregular',
            'severity' => 'extreme',
        ]));

        $this->assertRulesPass(ResolveIncidentRequest::class, $user, $household, [
            'resolution_notes' => 'Resuelto',
            'operational_status' => 'working',
            'new_expense' => ['title' => 'Reparación', 'amount_minor' => 9200],
        ]);

        $this->assertArrayHasKey('body', $this->validateRequest(StoreTaskCommentRequest::class, $user, $household, [
            'body' => '',
        ], $task));
        $this->assertRulesPass(StoreTaskCommentRequest::class, $user, $household, [
            'body' => 'Comentario',
            'parent_id' => '00000000-0000-0000-0000-000000000001',
        ], $task);

        $this->assertRulesPass(RescheduleTaskRequest::class, $user, $household, [
            'occurrence_id' => '00000000-0000-0000-0000-000000000001',
            'due_date' => '2026-12-29',
            'due_time' => '18:00',
            'scope' => 'future',
        ], $task);
        $this->assertArrayHasKey('scope', $this->validateRequest(RescheduleTaskRequest::class, $user, $household, [
            'due_date' => '2026-12-29',
            'scope' => 'invalid',
        ], $task));

        $this->assertRulesPass(ReassignTaskRequest::class, $user, $household, ['assigned_member_id' => $member->id], $task);
        $this->assertArrayHasKey('assigned_member_id', $this->validateRequest(ReassignTaskRequest::class, $user, $household, []));

        $this->assertRulesPass(CreateTasksFromTemplateRequest::class, $user, $household, [
            'starts_at' => '2027-01-10',
            'assigned_member_id' => $member->id,
            'items' => [['id' => '00000000-0000-0000-0000-000000000001', 'enabled' => true, 'assigned_member_id' => $member->id]],
        ]);

        $this->assertRulesPass(SaveTaskTemplateRequest::class, $user, $household, [
            'name' => 'Plantilla invierno',
            'category' => 'maintenance',
            'recurrence_frequency' => 'yearly',
            'recurrence_interval' => 1,
            'items' => [[
                'kind' => 'maintenance',
                'title' => 'Revisar caldera',
                'priority' => 'high',
                'maintenance_type' => 'preventive',
                'estimated_minutes' => 30,
                'inventory_item_id' => $item->id,
                'steps' => ['Comprobar presión'],
            ]],
        ]);
        $this->assertArrayHasKey('name', $this->validateRequest(SaveTaskTemplateRequest::class, $user, $household, [
            'name' => '',
            'items' => [['title' => 'Paso']],
        ]));
        $this->assertArrayHasKey('items.0.title', $this->validateRequest(SaveTaskTemplateRequest::class, $user, $household, [
            'name' => 'Plantilla',
            'items' => [['title' => '']],
        ]));
    }

    /**
     * @param  class-string<Request>  $requestClass
     * @param  array<string, mixed>  $payload
     */
    private function assertRulesPass(string $requestClass, $user, $household, array $payload, ?Task $task = null): void
    {
        $errors = $this->validateRequest($requestClass, $user, $household, $payload, $task);
        $this->assertSame([], $errors, 'Unexpected validation errors: '.json_encode($errors));
    }

    /**
     * @param  class-string<Request>  $requestClass
     * @param  array<string, mixed>  $payload
     * @return array<string, list<string>>
     */
    private function validateRequest(string $requestClass, $user, $household, array $payload, ?Task $task = null): array
    {
        $request = $requestClass::create('/households/'.$household->id.'/tasks', 'POST', $payload);
        $request->setUserResolver(fn () => $user);
        $request->setRouteResolver(fn () => new class($household, $task)
        {
            public function __construct(private $household, private $task) {}

            public function parameter(string $key, mixed $default = null): mixed
            {
                return match ($key) {
                    'household' => $this->household,
                    'task' => $this->task,
                    default => null,
                };
            }
        });

        $validator = Validator::make($payload, $request->rules());
        if (method_exists($request, 'after')) {
            foreach ($request->after() as $callback) {
                $callback($validator);
            }
        }

        return $validator->errors()->toArray();
    }
}
