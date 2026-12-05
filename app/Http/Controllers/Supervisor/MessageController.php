<?php

namespace App\Http\Controllers\Supervisor;

use App\Http\Controllers\Controller;
use App\Http\Requests\MessageRequest;
use App\Models\Alert;
use App\Models\Locality;
use App\Models\Message;
use App\Models\Syndrome;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MessageController extends Controller
{
    public function index(Request $request): View
    {
        $localities = Locality::where('is_active', true)->orderBy('name')->get();
        $syndromes = Syndrome::where('is_active', true)->orderBy('label')->get();
        $messages = Message::with(['syndrome', 'localities', 'author'])
            ->orderByDesc('published_at')
            ->get();

        $prefillAlert = null;
        if ($request->filled('alert_id')) {
            $prefillAlert = Alert::with(['locality', 'syndrome'])->find($request->query('alert_id'));
        }

        return view('supervisor.messages', compact('localities', 'syndromes', 'messages', 'prefillAlert'));
    }

    public function store(MessageRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $message = Message::create([
            'title'        => $data['title'],
            'body'         => $data['body'],
            'syndrome_id'  => $data['syndrome_id'] ?? null,
            'alert_id'     => $data['alert_id'] ?? null,
            'author_id'    => $request->user()->id,
            'is_published' => 1,
            'published_at' => now(),
        ]);

        $message->localities()->sync($data['localities']);

        return redirect()
            ->route('supervisor.messages.index', ['tab' => 'published'])
            ->with('status', 'Message de sensibilisation publié.');
    }

    public function archive(Message $message): RedirectResponse
    {
        $message->update(['is_published' => 0]);

        return redirect()
            ->route('supervisor.messages.index', ['tab' => 'published'])
            ->with('status', 'Message archivé.');
    }
}