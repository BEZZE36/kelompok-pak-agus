<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\SendNewsletterJob;
use App\Models\NewsletterCampaign;
use App\Models\NewsletterSubscriber;
use App\Traits\LogsActivity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NewsletterController extends Controller
{
    use LogsActivity;

    /**
     * Display list of newsletter subscribers
     */
    public function index(Request $request)
    {
        $query = NewsletterSubscriber::query();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('email', 'ilike', "%{$search}%")
                    ->orWhere('name', 'ilike', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->where('is_active', true);
            } elseif ($request->status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        $subscribers = $query->latest('subscribed_at')
            ->paginate(20)
            ->withQueryString();

        $stats = [
            'total' => NewsletterSubscriber::count(),
            'active' => NewsletterSubscriber::where('is_active', true)->count(),
            'inactive' => NewsletterSubscriber::where('is_active', false)->count(),
            'this_month' => NewsletterSubscriber::whereMonth('subscribed_at', now()->month)
                ->whereYear('subscribed_at', now()->year)
                ->count(),
        ];

        return response()->json([
            'subscribers' => $subscribers,
            'stats' => $stats,
            'filters' => $request->only(['search', 'status']),
        ]);
    }

    /**
     * Toggle subscriber status
     */
    public function toggleStatus(NewsletterSubscriber $subscriber)
    {
        $wasActive = $subscriber->is_active;

        $subscriber->update([
            'is_active' => !$subscriber->is_active,
            'unsubscribed_at' => $subscriber->is_active ? now() : null,
            'disabled_by_admin' => $wasActive ? true : false,
        ]);

        $this->logToggle($subscriber, 'Newsletter Subscriber', 'is_active', $subscriber->is_active, $subscriber->email);

        $status = $subscriber->is_active ? 'diaktifkan' : 'dinonaktifkan';
        return response()->json([
            'success' => true,
            'message' => "Subscriber berhasil {$status}.",
            'is_active' => $subscriber->is_active
        ]);
    }

    /**
     * Delete subscriber
     */
    public function destroy(NewsletterSubscriber $subscriber)
    {
        $email = $subscriber->email;
        $this->logDelete($subscriber, 'Newsletter Subscriber', $email);

        $subscriber->delete();

        return response()->json([
            'success' => true,
            'message' => 'Subscriber berhasil dihapus.'
        ]);
    }

    /**
     * Bulk delete subscribers
     */
    public function bulkDelete(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:newsletter_subscribers,id',
        ]);

        $count = count($request->ids);
        NewsletterSubscriber::whereIn('id', $request->ids)->delete();

        $this->logBulk('delete', 'Newsletter Subscriber', $count);

        return response()->json([
            'success' => true,
            'message' => $count . ' subscriber berhasil dihapus.'
        ]);
    }

    /**
     * Export subscribers to CSV
     */
    public function export(Request $request)
    {
        $query = NewsletterSubscriber::query();

        if ($request->status === 'active') {
            $query->where('is_active', true);
        }

        $subscribers = $query->orderBy('email')->get();

        $this->logExport('Newsletter Subscriber', 'CSV', $subscribers->count());

        $filename = 'newsletter_subscribers_' . date('Y-m-d') . '.csv';
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($subscribers) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Email', 'Nama', 'Status', 'Tanggal Subscribe', 'IP Address']);

            foreach ($subscribers as $sub) {
                fputcsv($file, [
                    $sub->email,
                    $sub->name ?? '-',
                    $sub->is_active ? 'Aktif' : 'Tidak Aktif',
                    $sub->subscribed_at?->format('Y-m-d H:i:s') ?? '-',
                    $sub->ip_address ?? '-',
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    // ============ CAMPAIGN MANAGEMENT ============

    /**
     * Display list of newsletter campaigns
     */
    public function campaigns(Request $request)
    {
        $query = NewsletterCampaign::with('creator');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $campaigns = $query->latest()
            ->paginate(15)
            ->withQueryString();

        $stats = [
            'total' => NewsletterCampaign::count(),
            'draft' => NewsletterCampaign::where('status', 'draft')->count(),
            'sent' => NewsletterCampaign::where('status', 'sent')->count(),
            'activeSubscribers' => NewsletterSubscriber::where('is_active', true)->count(),
        ];

        return response()->json([
            'campaigns' => $campaigns,
            'stats' => $stats,
            'filters' => $request->only(['status']),
        ]);
    }

    /**
     * Show form to create new campaign
     */
    public function createCampaign()
    {
        $activeSubscribers = NewsletterSubscriber::where('is_active', true)->count();

        return response()->json([
            'activeSubscribers' => $activeSubscribers,
        ]);
    }

    /**
     * Store new campaign
     */
    public function storeCampaign(Request $request)
    {
        $validated = $request->validate([
            'subject' => 'required|string|max:255',
            'content' => 'required|string',
        ], [
            'subject.required' => 'Subjek email wajib diisi.',
            'content.required' => 'Konten email wajib diisi.',
        ]);

        $campaign = NewsletterCampaign::create([
            'subject' => $validated['subject'],
            'content' => $validated['content'],
            'status' => 'draft',
            'created_by' => Auth::guard('admin')->id(),
        ]);

        $this->logCreate($campaign, 'Newsletter Campaign', $campaign->subject);

        return response()->json([
            'success' => true,
            'message' => 'Campaign berhasil dibuat.',
            'campaign' => $campaign,
            'redirect' => route('admin.newsletter.campaigns.edit', $campaign)
        ], 201);
    }

    /**
     * Show form to edit campaign
     */
    public function editCampaign(NewsletterCampaign $campaign)
    {
        if (!$campaign->canEdit()) {
            return response()->json([
                'success' => false,
                'message' => 'Campaign tidak dapat diedit.'
            ], 422);
        }

        $activeSubscribers = NewsletterSubscriber::where('is_active', true)->count();

        return response()->json([
            'campaign' => $campaign,
            'activeSubscribers' => $activeSubscribers,
        ]);
    }

    /**
     * Update campaign
     */
    public function updateCampaign(Request $request, NewsletterCampaign $campaign)
    {
        if (!$campaign->canEdit()) {
            return response()->json([
                'success' => false,
                'message' => 'Campaign tidak dapat diedit.'
            ], 422);
        }

        $oldValues = $campaign->only(['subject', 'content']);

        $validated = $request->validate([
            'subject' => 'required|string|max:255',
            'content' => 'required|string',
        ]);

        $campaign->update($validated);

        $newValues = $campaign->only(['subject', 'content']);
        $this->logUpdate($campaign, 'Newsletter Campaign', $oldValues, $newValues, $campaign->subject);

        return response()->json([
            'success' => true,
            'message' => 'Campaign berhasil diperbarui.',
            'campaign' => $campaign->fresh()
        ]);
    }

    /**
     * Delete campaign
     */
    public function destroyCampaign(NewsletterCampaign $campaign)
    {
        if (!$campaign->canEdit()) {
            return response()->json([
                'success' => false,
                'message' => 'Campaign tidak dapat dihapus.'
            ], 422);
        }

        $subject = $campaign->subject;
        $this->logDelete($campaign, 'Newsletter Campaign', $subject);

        $campaign->delete();

        return response()->json([
            'success' => true,
            'message' => 'Campaign berhasil dihapus.'
        ]);
    }

    /**
     * Preview campaign email (returns HTML directly for browser or JSON for API)
     */
    public function previewCampaign(NewsletterCampaign $campaign)
    {
        $html = view('emails.newsletter', [
            'subject' => $campaign->subject,
            'content' => $campaign->content,
            'recipientName' => 'Preview User',
            'recipientEmail' => 'preview@example.com',
            'unsubscribeUrl' => url('/user/newsletter/unsubscribe'),
        ])->render();

        // If AJAX request, return JSON
        if (request()->ajax() || request()->wantsJson()) {
            return response()->json([
                'success' => true,
                'html' => $html,
                'subject' => $campaign->subject
            ]);
        }

        // For direct browser access, return HTML page
        return response($html)->header('Content-Type', 'text/html');
    }


    /**
     * Send campaign to all active subscribers
     */
    public function sendCampaign(NewsletterCampaign $campaign)
    {
        if (!$campaign->canSend()) {
            return response()->json([
                'success' => false,
                'message' => 'Campaign tidak dapat dikirim.'
            ], 422);
        }

        $activeSubscribers = NewsletterSubscriber::where('is_active', true)->count();

        if ($activeSubscribers === 0) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak ada subscriber aktif.'
            ], 422);
        }

        // Mark as sending
        $campaign->markAsSending($activeSubscribers);

        // Dispatch job synchronously (no queue worker needed)
        try {
            dispatch_sync(new SendNewsletterJob($campaign));

            $this->logSend($campaign, 'Newsletter Campaign', "{$campaign->subject} ke {$activeSubscribers} subscriber");

            return response()->json([
                'success' => true,
                'message' => "Campaign berhasil dikirim ke {$activeSubscribers} subscriber."
            ]);
        } catch (\Exception $e) {
            $campaign->update(['status' => 'failed']);
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengirim: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Cancel sending campaign
     */
    public function cancelCampaign(NewsletterCampaign $campaign)
    {
        if ($campaign->status !== 'sending') {
            return response()->json([
                'success' => false,
                'message' => 'Campaign tidak dalam status mengirim.'
            ], 422);
        }

        $campaign->update([
            'status' => 'draft',
            'sent_count' => 0,
            'failed_count' => 0,
            'total_recipients' => 0,
        ]);

        $this->logActivity('update', "Membatalkan pengiriman campaign: {$campaign->subject}", $campaign);

        return response()->json([
            'success' => true,
            'message' => 'Pengiriman campaign dibatalkan.'
        ]);
    }

    /**
     * Send test email to admin
     */
    public function sendTestEmail(Request $request, NewsletterCampaign $campaign)
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        try {
            \Illuminate\Support\Facades\Mail::to($request->email)
                ->send(new \App\Mail\NewsletterMail($campaign, $request->email, 'Test User'));

            return response()->json([
                'success' => true,
                'message' => 'Email test berhasil dikirim ke ' . $request->email
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengirim email: ' . $e->getMessage()
            ], 500);
        }
    }
}
