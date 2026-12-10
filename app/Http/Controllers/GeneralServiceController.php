<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\User;
use App\Models\ZoomRoom;
use App\Notifications\NewZoomBooking;
use App\Notifications\ZoomBookingStatusUpdated;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;

class GeneralServiceController extends Controller
{
    // Pengajuan Zoom. Ruang Jambi ditangani RoomBookingController.
    public function bookingForm(string $type)
    {
        abort_unless($type === 'zoom', 404);
        $bookings = Booking::with('zoomRoom')->where('type', 'zoom')->where('ends_at', '>=', now()->startOfWeek())
            ->whereIn('status', ['menunggu', 'disetujui'])
            ->orderBy('starts_at')->get();
        $calendarBookings = $bookings->map(function (Booking $booking): array {
            return [
                'title' => $booking->zoomRoom ? '['.$booking->zoomRoom->zoom_room.'] '.$booking->title : $booking->title,
                'status' => $booking->status,
                'start' => $booking->starts_at->toIso8601String(),
                'end' => $booking->ends_at->toIso8601String(),
            ];
        })->values();

        return view('general.booking-form', compact('type', 'calendarBookings'));
    }

    public function storeBooking(Request $request, string $type)
    {
        abort_unless($type === 'zoom', 404);
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'starts_at' => 'required|date|after:now', 'ends_at' => 'required|date|after:starts_at',
            'participants' => 'required|integer|min:1|max:10000',
            'live_streaming' => 'nullable|boolean',
        ]);

        $data['live_streaming'] = $request->boolean('live_streaming');
        $data['purpose'] = $data['live_streaming'] ? 'Memerlukan akses live streaming.' : 'Tidak memerlukan akses live streaming.';

        $booking = Booking::create($data + ['requested_by' => $request->user()->nip_lama, 'type' => 'zoom']);

        // WA ke grup Tim Jarkom bila diatur, selain itu ke tiap petugas jarkom.
        $waGroup = config('services.whatsapp.jarkom_group');
        if (filled($waGroup)) {
            Notification::route('whatsapp', $waGroup)->notify(new NewZoomBooking($booking));
        } else {
            Notification::send(User::where('is_jarkom', 1)->get(), new NewZoomBooking($booking));
        }

        return redirect()->route('general.booking.form', $type)->with('success', 'Pengajuan berhasil dikirim.');
    }

    public function bookingHistory(string $type)
    {
        abort_unless($type === 'zoom', 404);
        $bookings = Booking::where('type', 'zoom')->where('requested_by', request()->user()->nip_lama)->latest()->paginate(10);

        return view('general.booking-history', compact('type', 'bookings'));
    }

    public function destroyBooking(string $type, Booking $booking)
    {
        abort_unless($type === 'zoom' && $booking->type === $type, 404);
        abort_unless($booking->requested_by === request()->user()->nip_lama, 403);
        $booking->delete();

        return back()->with('success', 'Pengajuan berhasil dihapus.');
    }

    public function adminZoomBookings()
    {
        $bookings = Booking::with(['requester', 'zoomRoom'])->where('type', 'zoom')->latest()->paginate(15);

        return view('general.admin-zoom-bookings', compact('bookings'));
    }

    public function showZoomBooking(Booking $booking)
    {
        abort_unless($booking->type === 'zoom', 404);
        $booking->load(['requester', 'zoomRoom']);
        $zoomRooms = ZoomRoom::orderBy('zoom_room')->get();

        return view('general.admin-zoom-show', compact('booking', 'zoomRooms'));
    }

    public function updateZoomBooking(Request $request, Booking $booking)
    {
        abort_unless($booking->type === 'zoom', 404);
        $data = $request->validate([
            'status' => 'required|in:menunggu,disetujui,ditolak',
            'id_zoom_room' => 'nullable|exists:zoom_rooms,id',
            'admin_notes' => 'nullable|string|max:2000',
        ]);

        if ($data['status'] === 'disetujui' && empty($data['id_zoom_room'])) {
            return back()->withErrors(['id_zoom_room' => 'Pilih Ruang Zoom sebelum menyetujui pengajuan.'])->withInput();
        }

        if ($data['status'] === 'disetujui') {
            $conflict = Booking::where('type', 'zoom')->where('status', 'disetujui')->where('id_zoom_room', $data['id_zoom_room'])
                ->where('id', '!=', $booking->id)->where('starts_at', '<', $booking->ends_at)->where('ends_at', '>', $booking->starts_at)->exists();
            if ($conflict) {
                return back()->withErrors(['id_zoom_room' => 'Ruang Zoom yang dipilih sudah terpakai pada jadwal tersebut.'])->withInput();
            }
        }

        $previousStatus = $booking->status;
        $booking->update($data);

        if ($previousStatus !== $booking->status) {
            $booking->requester?->notify(new ZoomBookingStatusUpdated($booking));
        }

        if ($data['status'] === 'disetujui') {
            $overlapping = Booking::with('requester')->where('type', 'zoom')
                ->where('status', 'menunggu')
                ->where('id', '!=', $booking->id)
                ->where('starts_at', '<', $booking->ends_at)
                ->where('ends_at', '>', $booking->starts_at)
                ->get();

            foreach ($overlapping as $rejected) {
                $rejected->update([
                    'status' => 'ditolak',
                    'admin_notes' => 'Ditolak otomatis karena jadwal beririsan dengan pengajuan Zoom yang telah disetujui.',
                ]);
                $rejected->requester?->notify(new ZoomBookingStatusUpdated($rejected));
            }
        }

        return redirect()->route('admin.zoom-reports.show', $booking)->with('success', 'Tindak lanjut pengajuan Zoom berhasil disimpan.');
    }
}
