<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\SupportMessage;
use App\Models\SupportTicket;
use App\Services\SupportLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class IntegrationController extends Controller
{
    /**
     * Получить сообщение от CRM
     * POST /api/integration/messages
     */
    public function receiveMessage(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'external_ticket_id' => 'required|uuid',
            'message' => 'required_without:attachments|string|nullable',
            'attachments' => 'nullable|array',
            'sender' => ['required', Rule::in(['tma', 'crm'])],
        ]);

        try {
            // Находим тикет по external_id или по id
            $ticket = SupportTicket::where('external_id', $validated['external_ticket_id'])
                ->orWhere('id', $validated['external_ticket_id'])
                ->firstOrFail();

            // Проверка на дубликат по external_message_id (если придет)
            if ($request->has('external_message_id')) {
                $existing = SupportMessage::where('external_message_id', $request->input('external_message_id'))
                    ->where('ticket_id', $ticket->id)
                    ->first();
                
                if ($existing) {
                    return response()->json([
                        'success' => true,
                        'message' => 'Message already exists',
                        'data' => $existing,
                    ], 200);
                }
            }

            DB::beginTransaction();

            $message = SupportMessage::create([
                'ticket_id' => $ticket->id,
                'sender' => $validated['sender'],
                'body' => $validated['message'] ?? null,
                'attachments' => $validated['attachments'] ?? null,
                'external_message_id' => $request->input('external_message_id'),
                'created_at' => now(),
            ]);

            SupportLogger::logMessageReceivedFromCrm($message);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Message received',
                'data' => $message,
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            SupportLogger::logError('Processing integration message', $e, $validated);

            return response()->json([
                'success' => false,
                'message' => 'Error processing message',
            ], 500);
        }
    }

    /**
     * Получить изменение статуса от CRM
     * POST /api/integration/status
     */
    public function receiveStatusChange(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'external_ticket_id' => 'required|uuid',
            'status' => ['required', Rule::in(['open', 'in_progress', 'closed'])],
        ]);

        try {
            $ticket = SupportTicket::where('external_id', $validated['external_ticket_id'])
                ->orWhere('id', $validated['external_ticket_id'])
                ->firstOrFail();

            DB::beginTransaction();

            $oldStatus = $ticket->status;
            $ticket->update(['status' => $validated['status']]);

            SupportLogger::logTicketStatusChanged($ticket, $oldStatus, $validated['status'], [
                'changed_by' => 'crm',
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Status updated',
                'data' => $ticket,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            SupportLogger::logError('Updating ticket status from integration', $e, $validated);

            return response()->json([
                'success' => false,
                'message' => 'Error updating status',
            ], 500);
        }
    }

    /**
     * Получить уведомление от CRM
     * POST /api/integration/notifications
     */
    public function receiveNotification(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'user_id' => 'required|integer|exists:users,id',
            'title' => 'required|string|max:255',
            'message' => 'required|string',
            'type' => 'nullable|string|in:info,success,warning,error',
            'attachments' => 'nullable|array',
        ]);

        try {
            DB::beginTransaction();

            // Логируем входящие attachments для отладки
            \Illuminate\Support\Facades\Log::info('Receiving notification with attachments', [
                'attachments_count' => count($validated['attachments'] ?? []),
                'attachments' => $validated['attachments'] ?? [],
            ]);

            $notification = Notification::create([
                'user_id' => $validated['user_id'],
                'title' => $validated['title'],
                'message' => $validated['message'],
                'type' => $validated['type'] ?? 'info',
                'attachments' => $validated['attachments'] ?? null,
                'read' => false,
            ]);

            DB::commit();

            // Логируем сохраненные attachments
            \Illuminate\Support\Facades\Log::info('Notification created', [
                'notification_id' => $notification->id,
                'attachments' => $notification->attachments,
                'attachments_type' => gettype($notification->attachments),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Notification received',
                'data' => $notification,
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();

            \Illuminate\Support\Facades\Log::error('Error processing notification from CRM', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'data' => $validated,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Error processing notification',
            ], 500);
        }
    }
}







