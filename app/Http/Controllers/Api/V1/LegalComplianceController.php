<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\CmsPage;
use App\Models\Grievance;
use App\Models\GrievanceHistory;
use App\Services\Compliance\ComplianceReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class LegalComplianceController extends Controller
{
    public function pages(): JsonResponse
    {
        $pages = CmsPage::published()
            ->orderBy('id')
            ->get(['slug', 'title', 'effective_at', 'updated_at'])
            ->map(fn (CmsPage $p) => $p->toApiArray());

        return response()->json([
            'success' => true,
            'data' => $pages,
        ]);
    }

    public function page(string $slug): JsonResponse
    {
        $page = CmsPage::published()->where('slug', $slug)->first();

        if (! $page) {
            return response()->json([
                'success' => false,
                'message' => 'Legal page not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $page->toApiArray(true),
        ]);
    }

    public function grievanceInfo(): JsonResponse
    {
        $identity = AppSetting::legalIdentity();

        return response()->json([
            'success' => true,
            'data' => [
                'company_legal_name' => $identity['company_legal_name'],
                'registered_office_address' => $identity['registered_office_address'],
                'support_email' => $identity['support_email'],
                'support_phone' => $identity['support_phone'],
                'grievance_officer_name' => $identity['grievance_officer_name'],
                'grievance_officer_designation' => $identity['grievance_officer_designation'],
                'grievance_email' => $identity['grievance_email'],
                'grievance_phone' => $identity['grievance_phone'],
                'working_days' => $identity['grievance_working_days'],
                'working_hours' => $identity['grievance_working_hours'],
                'review_officer_name' => $identity['grievance_review_officer'],
                'categories' => collect(Grievance::CATEGORIES)->map(fn ($label, $key) => [
                    'key' => $key,
                    'label' => $label,
                ])->values(),
            ],
        ]);
    }

    public function submitGrievance(Request $request): JsonResponse
    {
        // Reject any sensitive payment authentication fields if submitted
        foreach (['otp', 'upi_pin', 'cvv', 'card_number', 'password', 'pin'] as $forbidden) {
            if ($request->has($forbidden)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Never share OTP, UPI PIN, password, CVV, or full card number.',
                ], 422);
            }
        }

        $validator = Validator::make($request->all(), [
            'complainant_name' => ['nullable', 'string', 'max:120'],
            'complainant_email' => ['nullable', 'email', 'max:150'],
            'complainant_phone' => ['nullable', 'string', 'max:25'],
            'preferred_contact' => ['nullable', Rule::in(['email', 'phone', 'either'])],
            'category' => ['required', 'string', Rule::in(array_keys(Grievance::CATEGORIES))],
            'subject' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string', 'min:10', 'max:5000'],
            'transaction_reference' => ['nullable', 'string', 'max:120'],
            'transaction_date' => ['nullable', 'date'],
            'transaction_amount' => ['nullable', 'numeric', 'min:0'],
            'related_url' => ['nullable', 'url', 'max:500'],
            'consent_accepted' => ['accepted'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        $user = $request->user();
        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store('grievances', 'local');
        }

        $reference = 'GRV-'.strtoupper(Str::random(10));
        $officerName = AppSetting::get('grievance_officer_name') ?: 'Parthkumar Joshi';

        $grievance = DB::transaction(function () use ($request, $user, $reference, $officerName, $attachmentPath) {
            $record = Grievance::create([
                'reference_number' => $reference,
                'user_id' => $user->id,
                'complainant_name' => trim((string) ($request->input('complainant_name') ?: $user->name ?: 'Devotee')),
                'complainant_email' => $request->input('complainant_email', $user->email),
                'complainant_phone' => $request->input('complainant_phone', $user->phone),
                'preferred_contact' => $request->input('preferred_contact', 'email'),
                'category' => $request->input('category'),
                'subject' => trim((string) $request->input('subject')),
                'description' => trim((string) $request->input('description')),
                'transaction_reference' => $request->input('transaction_reference'),
                'transaction_date' => $request->input('transaction_date'),
                'transaction_amount' => $request->input('transaction_amount'),
                'related_url' => $request->input('related_url'),
                'attachment_path' => $attachmentPath,
                'consent_accepted' => true,
                'status' => 'submitted',
                'assigned_officer_name' => $officerName,
            ]);

            GrievanceHistory::create([
                'grievance_id' => $record->id,
                'actor_user_id' => $user->id,
                'actor_type' => 'user',
                'action_type' => 'submitted',
                'to_status' => 'submitted',
                'message' => 'Grievance submitted by user.',
                'is_internal' => false,
            ]);

            return $record;
        });

        return response()->json([
            'success' => true,
            'message' => "Grievance {$grievance->reference_number} submitted successfully.",
            'data' => [
                'reference_number' => $grievance->reference_number,
                'category' => $grievance->category,
                'subject' => $grievance->subject,
                'status' => $grievance->status,
                'status_label' => Grievance::STATUSES[$grievance->status] ?? $grievance->status,
                'assigned_officer_name' => $grievance->assigned_officer_name,
                'created_at' => $grievance->created_at?->toIso8601String(),
            ],
        ], 201);
    }

    public function myGrievances(Request $request): JsonResponse
    {
        $items = Grievance::query()
            ->where('user_id', $request->user()->id)
            ->latest('id')
            ->paginate(min(50, max(1, (int) $request->query('per_page', 15))));

        return response()->json([
            'success' => true,
            'data' => [
                'current_page' => $items->currentPage(),
                'last_page' => $items->lastPage(),
                'items' => $items->getCollection()->map(fn (Grievance $g) => [
                    'reference_number' => $g->reference_number,
                    'category' => $g->category,
                    'category_label' => Grievance::CATEGORIES[$g->category] ?? $g->category,
                    'subject' => $g->subject,
                    'status' => $g->status,
                    'status_label' => Grievance::STATUSES[$g->status] ?? $g->status,
                    'created_at' => $g->created_at?->toIso8601String(),
                    'updated_at' => $g->updated_at?->toIso8601String(),
                ])->values(),
            ],
        ]);
    }

    public function grievanceDetail(Request $request, string $reference): JsonResponse
    {
        $grievance = $this->findOwnedGrievance($request, $reference, ['publicHistories']);
        if ($grievance instanceof JsonResponse) {
            return $grievance;
        }

        return response()->json([
            'success' => true,
            'data' => [
                'reference_number' => $grievance->reference_number,
                'category' => $grievance->category,
                'category_label' => Grievance::CATEGORIES[$grievance->category] ?? $grievance->category,
                'subject' => $grievance->subject,
                'description' => $grievance->description,
                'transaction_reference' => $grievance->transaction_reference,
                'transaction_date' => $grievance->transaction_date?->toDateString(),
                'transaction_amount' => $grievance->transaction_amount,
                'related_url' => $grievance->related_url,
                'has_attachment' => (bool) $grievance->attachment_path,
                'status' => $grievance->status,
                'status_label' => Grievance::STATUSES[$grievance->status] ?? $grievance->status,
                'assigned_officer_name' => $grievance->assigned_officer_name,
                'resolution_summary' => $grievance->resolution_summary,
                'rejection_reason' => $grievance->rejection_reason,
                'review_officer_name' => $grievance->review_officer_name,
                'review_decision' => $grievance->review_decision,
                'created_at' => $grievance->created_at?->toIso8601String(),
                'disposed_at' => $grievance->disposed_at?->toIso8601String(),
                'histories' => $grievance->publicHistories->map(fn (GrievanceHistory $h) => [
                    'actor_type' => $h->actor_type,
                    'action_type' => $h->action_type,
                    'to_status' => $h->to_status,
                    'message' => $h->message,
                    'created_at' => $h->created_at?->toIso8601String(),
                ])->values(),
            ],
        ]);
    }

    public function replyGrievance(Request $request, string $reference): JsonResponse
    {
        $grievance = $this->findOwnedGrievance($request, $reference);
        if ($grievance instanceof JsonResponse) {
            return $grievance;
        }

        $validator = Validator::make($request->all(), [
            'message' => ['required', 'string', 'min:3', 'max:3000'],
        ]);
        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        DB::transaction(function () use ($grievance, $request) {
            $from = $grievance->status;
            $to = $from === 'awaiting_user_info' ? 'under_review' : $from;

            if ($to !== $from) {
                $grievance->update(['status' => $to]);
            }

            GrievanceHistory::create([
                'grievance_id' => $grievance->id,
                'actor_user_id' => $request->user()->id,
                'actor_type' => 'user',
                'action_type' => 'user_reply',
                'from_status' => $from,
                'to_status' => $to,
                'message' => trim((string) $request->input('message')),
                'is_internal' => false,
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Reply added successfully.',
            'data' => [
                'reference_number' => $grievance->reference_number,
                'status' => $grievance->fresh()->status,
            ],
        ]);
    }

    public function requestReview(Request $request, string $reference): JsonResponse
    {
        $grievance = $this->findOwnedGrievance($request, $reference);
        if ($grievance instanceof JsonResponse) {
            return $grievance;
        }
        if (! in_array($grievance->status, ['resolved', 'rejected', 'closed'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Review can only be requested after a grievance is resolved, rejected, or closed.',
            ], 422);
        }

        $validator = Validator::make($request->all(), [
            'reason' => ['required', 'string', 'min:5', 'max:2000'],
        ]);
        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $reviewOfficer = AppSetting::get('grievance_review_officer') ?: 'Parthkumar Joshi';

        DB::transaction(function () use ($grievance, $request, $reviewOfficer) {
            $from = $grievance->status;
            $grievance->update([
                'status' => 'review_requested',
                'review_requested_at' => now(),
                'review_officer_name' => $reviewOfficer,
                'reopened_at' => now(),
                'disposed_at' => null,
            ]);

            GrievanceHistory::create([
                'grievance_id' => $grievance->id,
                'actor_user_id' => $request->user()->id,
                'actor_type' => 'user',
                'action_type' => 'review_requested',
                'from_status' => $from,
                'to_status' => 'review_requested',
                'message' => trim((string) $request->input('reason')),
                'is_internal' => false,
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => "Review requested and assigned to {$reviewOfficer}.",
            'data' => [
                'reference_number' => $grievance->reference_number,
                'status' => 'review_requested',
                'review_officer_name' => $reviewOfficer,
            ],
        ]);
    }

    /**
     * Resolve a grievance by reference and enforce strict user ownership (IDOR protection).
     */
    private function findOwnedGrievance(Request $request, string $reference, array $with = []): Grievance|JsonResponse
    {
        $grievance = Grievance::query()
            ->where('reference_number', $reference)
            ->when(! empty($with), fn ($q) => $q->with($with))
            ->first();

        if (! $grievance) {
            return response()->json(['success' => false, 'message' => 'Grievance not found.'], 404);
        }

        if ((int) $grievance->user_id !== (int) $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Forbidden.'], 403);
        }

        return $grievance;
    }

    public function downloadAttachment(Request $request, string $reference)
    {
        $grievance = Grievance::where('reference_number', $reference)->firstOrFail();
        $user = $request->user();

        $isOwner = (int) $grievance->user_id === (int) $user->id;
        $isAuthorizedStaff = in_array($user->role, ['super_admin', 'support'], true);

        if (! $isOwner && ! $isAuthorizedStaff) {
            return response()->json(['success' => false, 'message' => 'Forbidden.'], 403);
        }

        if (! $grievance->attachment_path || ! Storage::disk('local')->exists($grievance->attachment_path)) {
            return response()->json(['success' => false, 'message' => 'Attachment not found.'], 404);
        }

        return Storage::disk('local')->download($grievance->attachment_path);
    }

    public function complianceReport(Request $request, ComplianceReportService $reportService): JsonResponse
    {
        $user = $request->user();
        if (! $user || ! in_array($user->role, ['super_admin', 'support'], true)) {
            return response()->json(['success' => false, 'message' => 'Forbidden.'], 403);
        }

        $month = max(1, min(12, (int) $request->query('month', now()->month)));
        $year = max(2020, min(2100, (int) $request->query('year', now()->year)));

        return response()->json([
            'success' => true,
            'data' => $reportService->generateMonthlyReport($month, $year),
        ]);
    }
}
