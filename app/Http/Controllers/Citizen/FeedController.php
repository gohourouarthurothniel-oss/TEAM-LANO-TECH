<?php

namespace App\Http\Controllers\Citizen;

use App\Http\Controllers\Controller;
use App\Models\Alert;
use App\Models\Locality;
use App\Models\Message;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FeedController extends Controller
{
    public function index(Request $request): View
    {
        $localities = Locality::where('is_active', true)->orderBy('name')->get();

        $selectedLocalityId = (int) $request->query('locality', 0);
        if ($selectedLocalityId <= 0 || !$localities->contains('id', $selectedLocalityId)) {
            $selectedLocalityId = (int) (
                $localities->firstWhere('name', 'Yamoussoukro')?->id
                ?? $localities->first()?->id
                ?? 0
            );
        }

        $messages = $this->buildFeedForLocality($selectedLocalityId);

        return view('citizen.feed', compact('localities', 'selectedLocalityId', 'messages'));
    }

    public function api(int $locality): JsonResponse
    {
        $items = $this->buildFeedForLocality($locality);

        return response()->json([
            'locality_id' => $locality,
            'messages'    => $items->values(),
        ]);
    }

    private function buildFeedForLocality(int $localityId)
    {
        if ($localityId <= 0) {
            return collect();
        }

        $validatedSyndromeIds = Alert::where('locality_id', $localityId)
            ->where('status', 'validee')
            ->pluck('syndrome_id');

        $hasAnyValidatedAlert = $validatedSyndromeIds->isNotEmpty();

        return Message::with('syndrome')
            ->where('is_published', true)
            ->whereHas('localities', fn ($q) => $q->where('localities.id', $localityId))
            ->get()
            ->map(function (Message $msg) use ($validatedSyndromeIds, $hasAnyValidatedAlert) {
                $msg->in_alert = $msg->syndrome_id
                    ? $validatedSyndromeIds->contains($msg->syndrome_id)
                    : $hasAnyValidatedAlert;

                return $msg;
            })
            ->sortBy([
                ['in_alert', 'desc'],
                ['published_at', 'desc'],
            ])
            ->values();
    }
}