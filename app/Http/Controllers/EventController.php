<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\User;
use App\Support\EventOwnership;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class EventController extends Controller
{
    /**
     * Display a listing of all events.
     */
    public function index(): JsonResponse
    {
        $events = Event::with('user:id,name')->get();

        return response()->json([
            'status' => true,
            'message' => 'Daftar seluruh event',
            'data' => $events,
        ], 200);
    }

    /**
     * Display the specified event if owned by the authenticated user.
     */
    public function show(Request $request, string $kode_event): JsonResponse
    {
        $event = Event::query()->whereKey($kode_event)->first();

        if (! $event) {
            return response()->json([
                'status' => false,
                'message' => 'Data event tidak ditemukan',
            ], 404);
        }

        $this->ensureOwner($request, $event);

        return response()->json([
            'status' => true,
            'message' => 'Detail data event',
            'data' => $event,
        ], 200);
    }

    /**
     * Store a newly created event owned by the authenticated user.
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'kode_event' => 'required|unique:events,kode_event',
            'nama_event' => 'required',
            'penyelenggara' => 'required',
            'lokasi' => 'required',
            'harga_tiket' => 'required|numeric',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validasi gagal',
                'errors' => $validator->errors(),
            ], 400);
        }

        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $validated = $validator->validated();
        $validated['user_id'] = $user->id;

        $event = Event::create($validated);

        return response()->json([
            'status' => true,
            'message' => 'Data event berhasil ditambahkan',
            'data' => $event,
        ], 201);
    }

    /**
     * Update the specified event if owned by the authenticated user.
     */
    public function update(Request $request, string $kode_event): JsonResponse
    {
        $event = Event::query()->whereKey($kode_event)->first();

        if (! $event) {
            return response()->json([
                'status' => false,
                'message' => 'Data event tidak ditemukan',
            ], 404);
        }

        $this->ensureOwner($request, $event);

        $validator = Validator::make($request->all(), [
            'nama_event' => 'required',
            'penyelenggara' => 'required',
            'lokasi' => 'required',
            'harga_tiket' => 'required|numeric',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validasi gagal',
                'errors' => $validator->errors(),
            ], 400);
        }

        $event->update($validator->validated());

        return response()->json([
            'status' => true,
            'message' => 'Data event berhasil diperbarui',
            'data' => $event,
        ], 200);
    }

    /**
     * Remove the specified event if owned by the authenticated user.
     */
    public function destroy(Request $request, string $kode_event): JsonResponse
    {
        $event = Event::query()->whereKey($kode_event)->first();

        if (! $event) {
            return response()->json([
                'status' => false,
                'message' => 'Data event tidak ditemukan',
            ], 404);
        }

        $this->ensureOwner($request, $event);

        $event->delete();

        return response()->json([
            'status' => true,
            'message' => 'Data event berhasil dihapus',
        ], 200);
    }

    /**
     * Abort with 403 if the authenticated user does not own the event.
     */
    private function ensureOwner(Request $request, Event $event): void
    {
        $user = $request->user();

        abort_unless(
            $user instanceof User && EventOwnership::allows($user->id, $event->user_id),
            403,
            'Event ini hanya dapat diakses oleh pemiliknya.'
        );
    }
}
