<?php

namespace App\Http\Controllers;

use App\Models\OfferwallNetwork;
use App\Models\Ticket;
use App\Notifications\SiteNotification;
use App\Services\TelegramService;
use Illuminate\Http\Request;

/** Destek biletleri: kullanıcı tarafı ve yönetim tarafı. */
class TicketController extends Controller
{
    public function index(Request $request)
    {
        $tickets = $request->user()->hasMany(Ticket::class)->latest('updated_at')->paginate(20);

        return view('support.index', compact('tickets'));
    }

    public function create(Request $request)
    {
        return view('support.create', [
            'categories' => Ticket::categoryLabels(),
            'networks' => OfferwallNetwork::where('is_active', true)->orderBy('sort')->get(),
            'preset' => $request->query('category'),
        ]);
    }

    public function store(Request $request, TelegramService $tg)
    {
        $data = $request->validate([
            'category' => ['required', 'in:'.implode(',', Ticket::CATEGORIES)],
            'subject' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:5000'],
            'network' => ['required_if:category,offerwall_missing', 'nullable', 'string', 'max:64'],
            'transaction_id' => ['nullable', 'string', 'max:128'],
            'offer_name' => ['required_if:category,offerwall_missing', 'nullable', 'string', 'max:190'],
            'completed_at' => ['nullable', 'date'],
            'expected_amount' => ['nullable', 'numeric', 'min:0'],
        ]);
        if ($request->user()->hasMany(Ticket::class)->where('status', '!=', 'closed')->count() >= 5) {
            return back()->withInput()->with('error', __('Açık bilet sayın sınıra ulaştı. Önce mevcut biletlerinin yanıtlanmasını bekle.'));
        }
        $meta = $data['category'] === 'offerwall_missing'
            ? array_filter(['network' => $data['network'] ?? null, 'transaction_id' => $data['transaction_id'] ?? null, 'offer' => $data['offer_name'] ?? null,
                'completed_at' => $data['completed_at'] ?? null, 'expected' => $data['expected_amount'] ?? null])
            : null;
        $ticket = Ticket::create(['user_id' => $request->user()->id, 'subject' => $data['subject'], 'category' => $data['category'],
            'meta' => $meta, 'status' => 'open', 'last_reply_at' => now()]);
        $ticket->messages()->create(['user_id' => $request->user()->id, 'body' => $data['body']]);
        $tg->admin('ticket', 'Yeni destek bileti #'.$ticket->id.': '.e($ticket->subject).' ('.e($request->user()->username).')');

        return redirect()->route('support.show', $ticket)->with('success', __('Bilet oluşturuldu. En kısa sürede yanıtlanacak.'));
    }

    public function show(Request $request, Ticket $ticket)
    {
        abort_unless($ticket->user_id === $request->user()->id, 403);

        return view('support.show', ['ticket' => $ticket->load('messages.user'), 'labels' => Ticket::categoryLabels(), 'admin' => false]);
    }

    public function reply(Request $request, Ticket $ticket, TelegramService $tg)
    {
        abort_unless($ticket->user_id === $request->user()->id, 403);
        $data = $request->validate(['body' => ['required', 'string', 'max:5000']]);
        $ticket->messages()->create(['user_id' => $request->user()->id, 'body' => $data['body']]);
        $ticket->update(['status' => 'open', 'last_reply_at' => now()]);
        $tg->admin('ticket', 'Bilet #'.$ticket->id.' yeni yanıt: '.e($request->user()->username));

        return back()->with('success', __('Mesajın gönderildi.'));
    }

    public function close(Request $request, Ticket $ticket)
    {
        abort_unless($ticket->user_id === $request->user()->id || $request->user()->isAdmin(), 403);
        $ticket->update(['status' => 'closed']);

        return back()->with('success', __('Bilet kapatıldı.'));
    }

    // ---------- Yönetim ----------

    public function adminIndex(Request $request)
    {
        $status = $request->query('status', 'open');
        $tickets = Ticket::with('user')->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($request->query('category'), fn ($q, $c) => $q->where('category', $c))
            ->orderBy('last_reply_at')->paginate(30)->withQueryString();

        return view('admin.tickets', ['tickets' => $tickets, 'status' => $status, 'labels' => Ticket::categoryLabels()]);
    }

    public function adminShow(Ticket $ticket)
    {
        $ticket->load('messages.user', 'user');
        $conversions = $ticket->category === 'offerwall_missing'
            ? \App\Models\OfferwallConversion::with('network')->where('user_id', $ticket->user_id)->latest('id')->limit(15)->get() : collect();

        return view('support.show', ['ticket' => $ticket, 'labels' => Ticket::categoryLabels(), 'admin' => true, 'conversions' => $conversions]);
    }

    public function adminReply(Request $request, Ticket $ticket)
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:5000']]);
        $ticket->messages()->create(['user_id' => $request->user()->id, 'is_staff' => true, 'body' => $data['body']]);
        $ticket->update(['status' => $request->boolean('close') ? 'closed' : 'answered', 'last_reply_at' => now()]);
        $ticket->user->notify(new SiteNotification('Destek biletin yanıtlandı: :s', ['s' => $ticket->subject], route('support.show', $ticket), 'bi-life-preserver'));

        return back()->with('success', __('Yanıt gönderildi.'));
    }
}
