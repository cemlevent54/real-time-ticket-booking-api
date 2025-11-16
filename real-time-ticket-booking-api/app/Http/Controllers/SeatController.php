<?php

namespace App\Http\Controllers;

use App\Repositories\SeatRepositoryInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * SeatController
 * 
 * SOLID - Single Responsibility Principle (SRP):
 * This controller is only responsible for HTTP request/response management.
 */
class SeatController extends Controller
{
    /**
     * @param SeatRepositoryInterface $seatRepository
     */
    public function __construct(
        private SeatRepositoryInterface $seatRepository
    ) {
    }

    /**
     * List seats for an event.
     * 
     * @param string $eventId
     * @param Request $request
     * @return JsonResponse
     */
    public function index(string $eventId, Request $request): JsonResponse
    {
        try {
            $status = $request->get('status'); // available, reserved, sold
            $limit = $request->get('limit', 100);

            $query = \App\Models\Seat::where('event_id', $eventId);

            if ($status) {
                $query->where('status', $status);
            }

            $seats = $query->orderBy('row')
                ->orderBy('column')
                ->limit($limit)
                ->get();

            return response()->json([
                'success' => true,
                'message' => 'Seats retrieved successfully.',
                'data' => [
                    'seats' => $seats,
                    'total' => $seats->count(),
                ],
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while retrieving seats.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}

