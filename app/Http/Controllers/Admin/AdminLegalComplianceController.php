<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\AppSetting;
use App\Models\CmsPage;
use App\Models\ComplianceOrder;
use App\Models\Grievance;
use App\Models\GrievanceHistory;
use App\Models\User;
use App\Services\Compliance\ComplianceReportService;
use App\Services\Compliance\HtmlSanitizerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class AdminLegalComplianceController extends Controller
{
    public function legalPages()
    {
        $pages = CmsPage::query()
            ->with('updatedBy:id,name')
            ->orderByRaw("FIELD(slug, 'about-us','privacy-policy','terms-conditions','refund-policy','cancellation-policy','delivery-policy','subscription-terms','grievance-redressal','contact-us') DESC")
            ->orderBy('id')
            ->get();

        $settings = AppSetting::legalIdentity();

        return view('admin.legal_pages', compact('pages', 'settings'));
    }

    public function showLegalPage(string $slug)
    {
        $page = CmsPage::with('updatedBy:id,name')->where('slug', $slug)->firstOrFail();

        return view('admin.legal_page_edit', compact('page'));
    }

    public function updateLegalPage(Request $request, int $id, HtmlSanitizerService $sanitizer)
    {
        $page = CmsPage::findOrFail($id);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'seo_title' => ['nullable', 'string', 'max:180'],
            'seo_description' => ['nullable', 'string', 'max:400'],
            'effective_at' => ['nullable', 'date'],
            'content' => ['required', 'string', 'max:100000'],
            'is_published' => ['nullable', 'boolean'],
        ]);

        $cleanHtml = $sanitizer->sanitize($data['content']);
        $publish = $request->boolean('is_published');

        $page->update([
            'title' => trim($data['title']),
            'seo_title' => isset($data['seo_title']) ? trim($data['seo_title']) : null,
            'seo_description' => isset($data['seo_description']) ? trim($data['seo_description']) : null,
            'effective_at' => $data['effective_at'] ?? $page->effective_at,
            'content' => $cleanHtml,
            'is_published' => $publish,
            'published_at' => $publish ? ($page->published_at ?? now()) : null,
            'archived_at' => null,
            'updated_by' => auth()->id(),
        ]);

        AdminAuditLog::record('update_legal_page', 'cms_pages', $page->id, [
            'slug' => $page->slug,
            'is_published' => $publish,
        ]);

        return back()->with('success', "{$page->title} saved successfully.");
    }

    public function toggleLegalPageStatus(int $id)
    {
        $page = CmsPage::findOrFail($id);
        $newState = ! $page->is_published;

        $page->update([
            'is_published' => $newState,
            'published_at' => $newState ? ($page->published_at ?? now()) : null,
            'updated_by' => auth()->id(),
        ]);

        AdminAuditLog::record('toggle_legal_page', 'cms_pages', $page->id, [
            'slug' => $page->slug,
            'is_published' => $newState,
        ]);

        return back()->with('success', "{$page->title} marked as ".($newState ? 'Published' : 'Draft').'.');
    }

    public function updateLegalSettings(Request $request)
    {
        $data = $request->validate([
            'platform_name' => ['required', 'string', 'max:160'],
            'company_legal_name' => ['required', 'string', 'max:180'],
            'registered_office_address' => ['required', 'string', 'max:500'],
            'support_email' => ['required', 'email', 'max:150'],
            'support_phone' => ['nullable', 'string', 'max:40'],
            'grievance_officer_name' => ['required', 'string', 'max:120'],
            'grievance_officer_designation' => ['required', 'string', 'max:120'],
            'grievance_review_officer' => ['required', 'string', 'max:120'],
            'grievance_email' => ['required', 'email', 'max:150'],
            'grievance_phone' => ['required', 'string', 'max:40'],
            'grievance_working_days' => ['required', 'string', 'max:80'],
            'grievance_working_hours' => ['required', 'string', 'max:80'],
            'business_timezone' => ['required', 'timezone'],
        ]);

        foreach ($data as $key => $val) {
            AppSetting::set($key, trim((string) $val), 'general');
        }
        AppSetting::set('contact_email', trim($data['support_email']), 'general');

        AdminAuditLog::record('update_legal_identity_settings', 'app_settings', null, [
            'company_legal_name' => $data['company_legal_name'],
            'grievance_email' => $data['grievance_email'],
        ]);

        return back()->with('success', 'Company & Grievance Officer settings updated.');
    }

    public function grievances(Request $request)
    {
        $status = (string) $request->query('status', 'all');
        $category = (string) $request->query('category', 'all');
        $search = trim((string) $request->query('q', ''));

        $query = Grievance::query()->with(['user:id,name,phone,email', 'assignedAdmin:id,name'])->latest('id');

        if ($status !== 'all' && array_key_exists($status, Grievance::STATUSES)) {
            $query->where('status', $status);
        }
        if ($category !== 'all' && array_key_exists($category, Grievance::CATEGORIES)) {
            $query->where('category', $category);
        }
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('reference_number', 'like', "%{$search}%")
                    ->orWhere('complainant_name', 'like', "%{$search}%")
                    ->orWhere('complainant_email', 'like', "%{$search}%")
                    ->orWhere('complainant_phone', 'like', "%{$search}%")
                    ->orWhere('transaction_reference', 'like', "%{$search}%");
            });
        }

        $grievances = $query->paginate(25)->withQueryString();

        $counts = [
            'all' => Grievance::count(),
            'pending' => Grievance::whereNotIn('status', Grievance::DISPOSED_STATUSES)->count(),
            'review_requested' => Grievance::where('status', 'review_requested')->count(),
            'disposed' => Grievance::whereIn('status', Grievance::DISPOSED_STATUSES)->count(),
        ];

        return view('admin.grievances', compact('grievances', 'status', 'category', 'search', 'counts'));
    }

    public function grievanceDetail(int $id)
    {
        $grievance = Grievance::with(['user', 'assignedAdmin', 'histories.actor'])->findOrFail($id);
        $staff = User::whereIn('role', ['super_admin', 'support'])->orderBy('name')->get(['id', 'name', 'role']);

        return view('admin.grievance_detail', compact('grievance', 'staff'));
    }

    public function updateGrievance(Request $request, int $id)
    {
        $grievance = Grievance::findOrFail($id);

        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Grievance::STATUSES))],
            'assigned_admin_id' => ['nullable', 'exists:users,id'],
            'assigned_officer_name' => ['nullable', 'string', 'max:120'],
            'ethics_classification' => ['nullable', Rule::in(array_keys(Grievance::ETHICS_CLASSIFICATIONS))],
            'resolution_summary' => ['nullable', 'string', 'max:4000'],
            'rejection_reason' => ['nullable', 'string', 'max:4000'],
            'review_decision' => ['nullable', 'string', 'max:4000'],
            'reply_message' => ['nullable', 'string', 'max:4000'],
            'is_internal' => ['nullable', 'boolean'],
        ]);

        DB::transaction(function () use ($grievance, $data, $request) {
            $fromStatus = $grievance->status;
            $toStatus = $data['status'];
            $isDisposed = in_array($toStatus, Grievance::DISPOSED_STATUSES, true);

            $update = [
                'status' => $toStatus,
                'assigned_admin_id' => $data['assigned_admin_id'] ?? $grievance->assigned_admin_id,
                'assigned_officer_name' => trim((string) ($data['assigned_officer_name'] ?? $grievance->assigned_officer_name)),
                'ethics_classification' => $data['ethics_classification'] ?? $grievance->ethics_classification,
                'resolution_summary' => $data['resolution_summary'] ?? $grievance->resolution_summary,
                'rejection_reason' => $data['rejection_reason'] ?? $grievance->rejection_reason,
                'review_decision' => $data['review_decision'] ?? $grievance->review_decision,
            ];

            if ($toStatus === 'acknowledged' && ! $grievance->acknowledged_at) {
                $update['acknowledged_at'] = now();
            }

            if ($isDisposed && ! $grievance->disposed_at) {
                $update['disposed_at'] = now();
            } elseif (! $isDisposed && $grievance->disposed_at) {
                $update['disposed_at'] = null;
                $update['reopened_at'] = now();
            }

            if ($toStatus === 'review_completed' && ! $grievance->review_completed_at) {
                $update['review_completed_at'] = now();
            }

            $grievance->update($update);

            $msg = trim((string) ($data['reply_message'] ?? ''));
            $isInternal = $request->boolean('is_internal');

            if ($fromStatus !== $toStatus || $msg !== '') {
                GrievanceHistory::create([
                    'grievance_id' => $grievance->id,
                    'actor_user_id' => auth()->id(),
                    'actor_type' => 'admin',
                    'action_type' => $isInternal ? 'internal_note' : ($msg !== '' ? 'admin_reply' : 'status_changed'),
                    'from_status' => $fromStatus,
                    'to_status' => $toStatus,
                    'message' => $msg !== '' ? $msg : "Status updated to {$toStatus}.",
                    'is_internal' => $isInternal,
                ]);
            }
        });

        AdminAuditLog::record('update_grievance', 'grievances', $grievance->id, [
            'reference_number' => $grievance->reference_number,
            'status' => $data['status'],
        ]);

        return back()->with('success', "Grievance {$grievance->reference_number} updated.");
    }

    public function downloadAttachment(int $id)
    {
        $grievance = Grievance::findOrFail($id);
        if (! $grievance->attachment_path || ! Storage::disk('local')->exists($grievance->attachment_path)) {
            abort(404, 'Attachment not found.');
        }

        return Storage::disk('local')->download($grievance->attachment_path);
    }

    public function complianceReport(Request $request, ComplianceReportService $reportService)
    {
        $month = max(1, min(12, (int) $request->query('month', now()->month)));
        $year = max(2020, min(2100, (int) $request->query('year', now()->year)));

        $report = $reportService->generateMonthlyReport($month, $year);
        $orders = ComplianceOrder::latest('received_date')->paginate(20);

        return view('admin.compliance_report', compact('report', 'orders', 'month', 'year'));
    }

    public function exportComplianceCsv(Request $request, ComplianceReportService $reportService)
    {
        $month = max(1, min(12, (int) $request->query('month', now()->month)));
        $year = max(2020, min(2100, (int) $request->query('year', now()->year)));
        $report = $reportService->generateMonthlyReport($month, $year);

        $filename = sprintf('compliance-report-%04d-%02d.csv', $year, $month);

        return response()->streamDownload(function () use ($report) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Compliance Report for the Month of '.$report['month_label'], $report['company_legal_name']]);
            fputcsv($out, ['S.No', 'Grievances/Appeals and Actions Taken', 'Number']);
            foreach ($report['rows'] as $row) {
                fputcsv($out, [$row['s_no'], $row['label'], $row['count'] === null ? '' : $row['count']]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    public function storeComplianceOrder(Request $request)
    {
        $data = $request->validate([
            'issuing_authority' => ['required', 'string', 'max:180'],
            'reference_number' => ['required', 'string', 'max:120'],
            'received_date' => ['required', 'date'],
            'subject' => ['required', 'string', 'max:240'],
            'summary' => ['nullable', 'string', 'max:3000'],
            'compliance_due_date' => ['nullable', 'date'],
            'status' => ['required', Rule::in(array_keys(ComplianceOrder::STATUSES))],
            'complied_date' => ['nullable', 'date'],
            'evidence_notes' => ['nullable', 'string', 'max:3000'],
        ]);

        $order = ComplianceOrder::create($data + ['created_by' => auth()->id()]);

        AdminAuditLog::record('create_compliance_order', 'compliance_orders', $order->id, [
            'reference_number' => $order->reference_number,
        ]);

        return back()->with('success', 'Regulatory order/advisory recorded.');
    }

    public function updateComplianceOrder(Request $request, int $id)
    {
        $order = ComplianceOrder::findOrFail($id);

        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(ComplianceOrder::STATUSES))],
            'complied_date' => ['nullable', 'date'],
            'evidence_notes' => ['nullable', 'string', 'max:3000'],
        ]);

        if ($data['status'] === 'complied' && empty($data['complied_date'])) {
            $data['complied_date'] = now()->toDateString();
        }

        $order->update($data);

        AdminAuditLog::record('update_compliance_order', 'compliance_orders', $order->id, [
            'status' => $order->status,
        ]);

        return back()->with('success', 'Compliance order updated.');
    }

    public function deleteComplianceOrder(int $id)
    {
        $order = ComplianceOrder::findOrFail($id);
        $ref = $order->reference_number;
        $order->delete();

        AdminAuditLog::record('delete_compliance_order', 'compliance_orders', $id, [
            'reference_number' => $ref,
        ]);

        return back()->with('success', "Compliance order {$ref} deleted.");
    }
}
