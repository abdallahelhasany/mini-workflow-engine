<?php

namespace Database\Seeders;

use App\Actions\CreateRequest;
use App\Actions\CreateWorkflow;
use App\Actions\TransitionRequest;
use App\Models\User;
use App\Models\Workflow;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DatabaseSeeder extends Seeder
{
    public function run(CreateWorkflow $createWorkflow, CreateRequest $createRequest, TransitionRequest $transition): void
    {
        $users = [
            'admin' => User::factory()->admin()->create(['name' => 'Nadia Farouk', 'email' => 'admin@example.com']),
            'operator' => User::factory()->create(['name' => 'Omar Haddad', 'email' => 'operator@example.com']),
            'ops2' => User::factory()->create(['name' => 'Lina Mostafa', 'email' => 'lina@example.com']),
            'viewer' => User::factory()->viewer()->create(['name' => 'Karim Saleh', 'email' => 'viewer@example.com']),
        ];

        $workflows = $this->createWorkflows($createWorkflow);

        $base = Carbon::now()->subHours(3);

        foreach ($this->requests() as $i => [$workflowName, $title, $description, $creator, $daysAgo, $steps]) {
            $workflow = $workflows[$workflowName];
            $at = $base->copy()->subDays($daysAgo)->addMinutes($i * 7);

            Carbon::setTestNow($at);
            $request = $createRequest->execute($workflow, $users[$creator], $title, $description);

            foreach ($steps as [$state, $actor, $comment, $hoursLater]) {
                $at = $at->copy()->addMinutes((int) ($hoursLater * 60));
                Carbon::setTestNow($at);
                $target = $workflow->states->firstWhere('name', $state);
                $transition->execute($request, $target->id, $users[$actor], $comment);
            }
        }

        Carbon::setTestNow();
    }

    /** @return array<string, Workflow> */
    private function createWorkflows(CreateWorkflow $create): array
    {
        $purchase = $create->execute(
            'Purchase approval',
            'Equipment and software purchases: from a draft, through manager review, to delivery.',
            [
                ['name' => 'Draft', 'color' => 'slate'],
                ['name' => 'Submitted', 'color' => 'sky'],
                ['name' => 'Manager review', 'color' => 'amber'],
                ['name' => 'Approved', 'color' => 'emerald'],
                ['name' => 'Ordered', 'color' => 'violet'],
                ['name' => 'Delivered', 'color' => 'emerald', 'is_final' => true],
                ['name' => 'Rejected', 'color' => 'rose'],
                ['name' => 'Cancelled', 'color' => 'slate', 'is_final' => true],
            ],
            0,
            [
                ['from' => 0, 'to' => 1, 'label' => 'Submit for approval'],
                ['from' => 0, 'to' => 7, 'label' => 'Cancel', 'requires_comment' => true],
                ['from' => 1, 'to' => 2, 'label' => 'Start review'],
                ['from' => 1, 'to' => 7, 'label' => 'Withdraw', 'requires_comment' => true],
                ['from' => 2, 'to' => 3, 'label' => 'Approve'],
                ['from' => 2, 'to' => 6, 'label' => 'Reject', 'requires_comment' => true],
                ['from' => 6, 'to' => 0, 'label' => 'Rework'],
                ['from' => 6, 'to' => 7, 'label' => 'Close', 'requires_comment' => true],
                ['from' => 3, 'to' => 4, 'label' => 'Place order'],
                ['from' => 4, 'to' => 5, 'label' => 'Mark delivered'],
            ],
        );

        $support = $create->execute(
            'Support ticket',
            'Customer support from first contact to closure, with a reopen path that must be explained.',
            [
                ['name' => 'New', 'color' => 'sky'],
                ['name' => 'Triaged', 'color' => 'slate'],
                ['name' => 'In progress', 'color' => 'amber'],
                ['name' => 'Waiting on customer', 'color' => 'violet'],
                ['name' => 'Resolved', 'color' => 'emerald'],
                ['name' => 'Closed', 'color' => 'slate', 'is_final' => true],
            ],
            0,
            [
                ['from' => 0, 'to' => 1, 'label' => 'Triage'],
                ['from' => 0, 'to' => 5, 'label' => 'Close as duplicate', 'requires_comment' => true],
                ['from' => 1, 'to' => 2, 'label' => 'Start work'],
                ['from' => 2, 'to' => 3, 'label' => 'Ask customer', 'requires_comment' => true],
                ['from' => 3, 'to' => 2, 'label' => 'Customer replied'],
                ['from' => 2, 'to' => 4, 'label' => 'Mark resolved'],
                ['from' => 4, 'to' => 5, 'label' => 'Close'],
                ['from' => 4, 'to' => 2, 'label' => 'Reopen', 'requires_comment' => true],
            ],
        );

        $leave = $create->execute(
            'Leave request',
            'Time-off requests approved by a manager before they are taken.',
            [
                ['name' => 'Submitted', 'color' => 'sky'],
                ['name' => 'Approved', 'color' => 'emerald'],
                ['name' => 'Declined', 'color' => 'rose', 'is_final' => true],
                ['name' => 'Completed', 'color' => 'slate', 'is_final' => true],
                ['name' => 'Cancelled', 'color' => 'slate', 'is_final' => true],
            ],
            0,
            [
                ['from' => 0, 'to' => 1, 'label' => 'Approve'],
                ['from' => 0, 'to' => 2, 'label' => 'Decline', 'requires_comment' => true],
                ['from' => 0, 'to' => 4, 'label' => 'Withdraw'],
                ['from' => 1, 'to' => 4, 'label' => 'Cancel approved leave', 'requires_comment' => true],
                ['from' => 1, 'to' => 3, 'label' => 'Mark as taken'],
            ],
        );

        return [
            'Purchase approval' => $purchase->load('states'),
            'Support ticket' => $support->load('states'),
            'Leave request' => $leave->load('states'),
        ];
    }

    /** [workflow, title, description, creator, days ago, [[state, actor, comment, hours later], ...]] */
    private function requests(): array
    {
        return [
            ['Purchase approval', 'Replace 4 developer laptops', 'Four 16-inch laptops for the backend team. The current machines are out of warranty and two no longer hold a charge.', 'operator', 21, [
                ['Submitted', 'operator', null, 0.3], ['Manager review', 'admin', null, 20], ['Approved', 'admin', 'Within the Q4 hardware budget.', 4],
                ['Ordered', 'ops2', 'PO 4471 sent to the vendor.', 26], ['Delivered', 'ops2', 'Received and asset-tagged.', 120],
            ]],
            ['Purchase approval', 'Annual license: design tool (12 seats)', 'Renewal of the design tool subscription, twelve seats, billed yearly.', 'ops2', 14, [
                ['Submitted', 'ops2', null, 0.2], ['Manager review', 'admin', null, 5], ['Rejected', 'admin', 'We only use 8 seats. Resubmit for 8.', 3], ['Draft', 'ops2', 'Reworking seat count.', 6],
                ['Submitted', 'ops2', 'Now 8 seats.', 4], ['Manager review', 'admin', null, 2], ['Approved', 'admin', 'Approved for 8 seats.', 3],
            ]],
            ['Purchase approval', 'Standing desks for the new office', 'Six sit-stand desks and cable trays.', 'operator', 9, [
                ['Submitted', 'operator', null, 0.5], ['Manager review', 'admin', null, 30],
            ]],
            ['Purchase approval', 'Conference tickets: PHP Summit', 'Two tickets and travel for the lead developers.', 'ops2', 6, [
                ['Submitted', 'ops2', null, 0.4], ['Manager review', 'admin', null, 2], ['Rejected', 'admin', 'Budget is frozen until January.', 24], ['Cancelled', 'ops2', 'Revisit next year.', 5],
            ]],
            ['Purchase approval', 'Replacement monitors', 'Three 27-inch monitors for the support desk.', 'operator', 2, [
                ['Submitted', 'operator', null, 0.2],
            ]],
            ['Purchase approval', 'Team offsite catering', 'Lunch for 24 people on the offsite day.', 'ops2', 1, []],

            ['Support ticket', 'Invoice PDF shows the wrong VAT number', 'Customer reports that the PDF for invoice 2291 carries the old VAT number.', 'ops2', 12, [
                ['Triaged', 'operator', null, 1], ['In progress', 'operator', null, 2], ['Resolved', 'operator', 'Template fixed and invoice regenerated.', 6], ['Closed', 'ops2', null, 48],
            ]],
            ['Support ticket', 'Cannot reset password', 'The reset email never arrives for one customer domain.', 'operator', 8, [
                ['Triaged', 'ops2', null, 0.5], ['In progress', 'ops2', null, 1], ['Waiting on customer', 'ops2', 'Asked for the bounce message from their mail admin.', 3],
                ['In progress', 'ops2', null, 26],
            ]],
            ['Support ticket', 'Export to CSV times out', 'Exports over 50k rows fail after 30 seconds.', 'ops2', 5, [
                ['Triaged', 'operator', null, 2], ['In progress', 'operator', null, 4], ['Resolved', 'operator', 'Export now streams in chunks.', 28], ['In progress', 'ops2', 'Customer says the file is still missing the last page of rows.', 20],
            ]],
            ['Support ticket', 'Duplicate of ticket about login loop', 'Same report as the login loop ticket.', 'operator', 4, [
                ['Closed', 'operator', 'Duplicate. Merged into the login loop ticket.', 0.1],
            ]],
            ['Support ticket', 'Dark mode toggle resets on refresh', 'The preference is not saved between visits.', 'ops2', 1, [
                ['Triaged', 'operator', null, 3],
            ]],
            ['Support ticket', 'Webhook retries not visible in dashboard', 'Customer cannot see retry attempts for failed deliveries.', 'operator', 0, []],

            ['Leave request', 'Annual leave: Dec 22 to Dec 29 (Nadia)', 'Family travel.', 'admin', 18, [
                ['Approved', 'admin', null, 2], ['Completed', 'admin', null, 200],
            ]],
            ['Leave request', 'Annual leave: Jan 5 to Jan 9 (Omar)', 'Moving flats.', 'operator', 7, [
                ['Approved', 'admin', null, 3],
            ]],
            ['Leave request', 'Sick leave: 2 days (Lina)', 'Doctor note attached.', 'ops2', 3, [
                ['Approved', 'admin', null, 1],
            ]],
            ['Leave request', 'Annual leave: Dec 15 to Dec 19 (Omar)', 'Overlaps with the release freeze.', 'operator', 10, [
                ['Declined', 'admin', 'Release freeze. Please pick the following week.', 5],
            ]],
            ['Leave request', 'Annual leave: Feb 2 to Feb 6 (Lina)', 'Not decided yet.', 'ops2', 1, []],
        ];
    }
}
