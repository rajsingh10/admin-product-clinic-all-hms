<?php

namespace App\Http\Controllers;

use App\Models\WhatsappBulkCampaign;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Schema;

class WhatsappBulkCampaignController extends Controller
{
    public function index(Request $request)
    {
        if (!$this->campaignsReady()) {
            return view('whatsapp_bulk.bulk_campaigns', [
                'campaigns' => new LengthAwarePaginator([], 0, 15),
                'stats' => $this->emptyStats(),
                'setupRequired' => true,
            ]);
        }

        $campaigns = WhatsappBulkCampaign::with(['template', 'creator'])
            ->when($request->search, function ($query, $search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('template_name', 'like', "%{$search}%")
                        ->orWhereHas('template', fn ($t) => $t->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($request->status, fn ($query, $status) => $query->where('status', $status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $stats = [
            'total' => WhatsappBulkCampaign::count(),
            'completed' => WhatsappBulkCampaign::where('status', 'completed')->count(),
            'partial' => WhatsappBulkCampaign::where('status', 'partial')->count(),
            'failed' => WhatsappBulkCampaign::where('status', 'failed')->count(),
            'messages_sent' => (int) WhatsappBulkCampaign::sum('sent_count'),
        ];

        return view('whatsapp_bulk.bulk_campaigns', compact('campaigns', 'stats'));
    }

    public function show(WhatsappBulkCampaign $bulkCampaign, Request $request)
    {
        if (!$this->campaignsReady()) {
            return redirect()
                ->route('whatsapp.bulk_campaigns')
                ->with('error', 'Bulk campaign tables are not set up yet. Please run the migration on the server.');
        }

        $bulkCampaign->load(['template', 'creator']);

        $recipients = $bulkCampaign->recipients()
            ->when($request->status, fn ($query, $status) => $query->where('status', $status))
            ->when($request->search, function ($query, $search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('lead_name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('whatsapp_bulk.bulk_campaign_show', [
            'campaign' => $bulkCampaign,
            'recipients' => $recipients,
        ]);
    }

    private function campaignsReady(): bool
    {
        return Schema::hasTable('whatsapp_bulk_campaigns')
            && Schema::hasTable('whatsapp_bulk_campaign_recipients');
    }

    private function emptyStats(): array
    {
        return [
            'total' => 0,
            'completed' => 0,
            'partial' => 0,
            'failed' => 0,
            'messages_sent' => 0,
        ];
    }
}
