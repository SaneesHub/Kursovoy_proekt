<?php

namespace App\Http\Controllers;

use App\Models\Message;
use App\Models\User;
use App\Models\UserRequest;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ChatController extends Controller
{
    public function createRequest(Request $request): JsonResponse
    {
        $data = $request->validate(['message' => ['required', 'string', 'max:512']]);
        $user = $request->user();

        return $this->withoutQueryDetails(fn () => DB::transaction(function () use ($user, $data) {
            $conversation = new UserRequest([
                'type_request' => 'Обращение в поддержку',
                'date_request' => now(),
                'status_review' => false,
            ]);
            $conversation->id_user = $user->getKey();
            $conversation->id_role = $user->id_role;
            $conversation->save();

            $message = $this->appendMessage($conversation, $user, $data['message']);

            return response()->json([
                'success' => true,
                'request_id' => $conversation->getKey(),
                'message' => $message,
            ]);
        }));
    }

    public function getMessages(Request $request, int $request_id): JsonResponse
    {
        return $this->withoutQueryDetails(function () use ($request, $request_id) {
            $conversation = $this->conversation($request->user(), $request_id);

            return response()->json($conversation->messages()->orderBy('id_message')->get());
        });
    }

    public function sendMessage(Request $request, int $request_id): JsonResponse
    {
        $data = $request->validate(['content' => ['required', 'string', 'max:512']]);

        return $this->withoutQueryDetails(function () use ($request, $request_id, $data) {
            $conversation = $this->conversation($request->user(), $request_id);

            return response()->json($this->appendMessage($conversation, $request->user(), $data['content']));
        });
    }

    public function listRequests(): JsonResponse
    {
        return $this->withoutQueryDetails(fn () => response()->json(
            UserRequest::query()->where('status_review', false)->orderByDesc('id_request')->paginate()
        ));
    }

    private function conversation(User $user, int $id): UserRequest
    {
        $query = UserRequest::query();

        if (! $user->canHandleSupport()) {
            $query->where('id_user', $user->getKey());
        }

        return $query->findOrFail($id);
    }

    private function appendMessage(UserRequest $conversation, User $user, string $content): Message
    {
        $message = new Message(['content' => $content, 'date_sending' => now()]);
        $message->id_user = $user->getKey();
        $message->id_role = $user->id_role;
        $conversation->messages()->save($message);

        return $message;
    }

    private function withoutQueryDetails(\Closure $operation): JsonResponse
    {
        try {
            return $operation();
        } catch (QueryException $exception) {
            Log::error('Support chat database operation failed.', ['sqlstate' => $exception->getCode()]);

            return response()->json(['error' => 'Чат временно недоступен.'], 503);
        }
    }
}
